<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Membership;
use App\Support\Documents\ProgressPdf;
use App\Support\Documents\ReceiptPdf;
use Illuminate\Http\Request;

/**
 * PDF downloads (MVP 14). Routes carry `can:` middleware; the policies are
 * checked again here.
 */
class DocumentController extends Controller
{
    public function receipt(Membership $membership)
    {
        $this->authorize('viewReceipt', $membership);
        abort_unless($membership->hasReceipt(), 404); // also for admins

        return ReceiptPdf::make($membership)->download(ReceiptPdf::filename($membership));
    }

    public function progress(Request $request, Client $client)
    {
        $this->authorize('viewProgress', $client);
        $range = (string) $request->query('range', '');

        return ProgressPdf::make($client, $range, $request->user())->download(ProgressPdf::filename($client, $range));
    }
}
