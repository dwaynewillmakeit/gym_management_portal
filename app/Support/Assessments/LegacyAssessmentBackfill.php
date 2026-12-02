<?php

namespace App\Support\Assessments;

use App\Models\BodyAssessment;
use App\Support\BusinessDate;
use Illuminate\Support\Facades\DB;

/**
 * Copies legacy measurements into body_assessments (decisions C29, R9, R20):
 * - each client's initial measurement columns -> one initial assessment dated start_date;
 * - each non-deleted progress report -> one assessment dated the report date.
 *
 * The source rows are only read, never changed. Values that can't be converted
 * stay empty, are kept verbatim in legacy_unparsed and appear in the report.
 * Idempotent through the unique (legacy_source, legacy_id) index.
 */
class LegacyAssessmentBackfill
{
    /** Legacy column => body_assessments column. */
    public const CLIENT_COLUMNS = ['bmi' => 'bmi', 'bone' => 'bone', 'muscle' => 'muscle', 'fat' => 'body_fat', 'water' => 'water'];
    public const REPORT_COLUMNS = ['weight' => 'weight', 'waist' => 'waist', 'thigh' => 'thigh', 'leg' => 'leg', 'arm' => 'arm', 'bust' => 'bust'];

    /**
     * @return array{
     *   clients:array{total:int, already:int, no_values:int, to_create:int},
     *   reports:array{total:int, deleted:int, already:int, to_create:int},
     *   values:array{converted:int, blank:int, unparsed:int},
     *   unparsed:list<array{source:string, id:int, client_id:int, field:string, original:string, reason:string}>,
     *   skipped:list<array{source:string, id:int, client_id:int, reason:string}>,
     *   rows:list<array>
     * }
     */
    public function analyse(): array
    {
        $report = [
            'clients' => ['total' => 0, 'already' => 0, 'no_values' => 0, 'to_create' => 0],
            'reports' => ['total' => 0, 'deleted' => 0, 'already' => 0, 'to_create' => 0],
            'values' => ['converted' => 0, 'blank' => 0, 'unparsed' => 0],
            'unparsed' => [],
            'skipped' => [],
            'rows' => [],
        ];

        $done = BodyAssessment::withTrashed()->whereNotNull('legacy_source')
            ->get(['legacy_source', 'legacy_id'])
            ->map(fn ($a) => $a->legacy_source . ':' . $a->legacy_id)
            ->flip();

        $clients = DB::table('clients')->orderBy('id')
            ->get(array_merge(['id', 'start_date', 'created_by', 'created_at'], array_keys(self::CLIENT_COLUMNS)));
        foreach ($clients as $c) {
            $report['clients']['total']++;
            if ($done->has(BodyAssessment::SOURCE_CLIENT_INITIAL . ':' . $c->id)) {
                $report['clients']['already']++;
                continue;
            }
            $row = $this->convert(BodyAssessment::SOURCE_CLIENT_INITIAL, $c, self::CLIENT_COLUMNS, $report);
            if ($row === null) {
                $report['clients']['no_values']++;
                continue;
            }
            $date = substr((string) $c->start_date, 0, 10);
            if (! BusinessDate::isValid($date)) {
                $report['skipped'][] = ['source' => BodyAssessment::SOURCE_CLIENT_INITIAL, 'id' => $c->id, 'client_id' => $c->id, 'reason' => 'missing or invalid start date'];
                continue;
            }
            $report['rows'][] = $row + ['client_id' => $c->id, 'assessed_on' => $date, 'is_initial' => true];
            $report['clients']['to_create']++;
        }

        $reports = DB::table('progress_reports')->orderBy('id')
            ->get(array_merge(['id', 'client_id', 'date', 'created_by', 'created_at', 'deleted_at'], array_keys(self::REPORT_COLUMNS)));
        foreach ($reports as $r) {
            $report['reports']['total']++;
            if ($r->deleted_at !== null) {
                $report['reports']['deleted']++;
                continue;
            }
            if ($done->has(BodyAssessment::SOURCE_PROGRESS_REPORT . ':' . $r->id)) {
                $report['reports']['already']++;
                continue;
            }
            $date = substr((string) $r->date, 0, 10);
            if (! BusinessDate::isValid($date)) {
                $report['skipped'][] = ['source' => BodyAssessment::SOURCE_PROGRESS_REPORT, 'id' => $r->id, 'client_id' => $r->client_id, 'reason' => 'missing or invalid date'];
                continue;
            }
            $row = $this->convert(BodyAssessment::SOURCE_PROGRESS_REPORT, $r, self::REPORT_COLUMNS, $report);
            if ($row === null) {
                $report['skipped'][] = ['source' => BodyAssessment::SOURCE_PROGRESS_REPORT, 'id' => $r->id, 'client_id' => $r->client_id, 'reason' => 'no measurements'];
                continue;
            }
            $report['rows'][] = $row + ['client_id' => $r->client_id, 'assessed_on' => $date, 'is_initial' => false];
            $report['reports']['to_create']++;
        }

        return $report;
    }

    /** Creates the planned assessments. Returns how many were created. */
    public function run(): int
    {
        $created = 0;
        foreach ($this->analyse()['rows'] as $row) {
            $created += DB::transaction(function () use ($row) {
                $exists = BodyAssessment::withTrashed()
                    ->where('legacy_source', $row['legacy_source'])->where('legacy_id', $row['legacy_id'])
                    ->lockForUpdate()->exists();
                if ($exists) {
                    return 0;
                }
                $assessment = new BodyAssessment();
                $assessment->forceFill($row);
                $assessment->timestamps = false; // keep the source row's created_at
                $assessment->save();

                return 1;
            });
        }

        return $created;
    }

    /** Converts one source row; null when it holds nothing at all (no value, nothing unparsed). */
    private function convert(string $source, object $src, array $columns, array &$report): ?array
    {
        $values = array_fill_keys(Metrics::keys(), null);
        $unparsed = [];
        foreach ($columns as $legacy => $metric) {
            $result = LegacyValueParser::parse($metric, $src->$legacy);
            $report['values'][$result['status'] === LegacyValueParser::OK ? 'converted' : $result['status']]++;
            if ($result['status'] === LegacyValueParser::OK) {
                $values[$metric] = $result['value'];
            } elseif ($result['status'] === LegacyValueParser::UNPARSED) {
                $unparsed[$metric] = (string) $src->$legacy;
                $report['unparsed'][] = [
                    'source' => $source, 'id' => $src->id, 'client_id' => $src->client_id ?? $src->id,
                    'field' => $legacy, 'original' => (string) $src->$legacy, 'reason' => $result['reason'],
                ];
            }
        }

        if (array_filter($values, fn ($v) => $v !== null) === [] && $unparsed === []) {
            return null;
        }

        $createdAt = $src->created_at ?? now();

        return $values + [
            'legacy_source' => $source,
            'legacy_id' => $src->id,
            'legacy_unparsed' => $unparsed ?: null,
            'created_by' => $src->created_by,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }
}
