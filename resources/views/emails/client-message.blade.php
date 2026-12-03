<!doctype html>
<html lang="en">
<body style="margin:0; padding:24px; background:#f5f5f9; font-family: 'Public Sans', Arial, sans-serif; color:#566a7f;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:8px;">
    <tr>
      <td style="padding:20px 24px; border-bottom:2px solid #696cff;">
        <strong style="font-size:18px; color:#696cff;">{{ config('gym.name') }}</strong>
      </td>
    </tr>
    <tr>
      <td style="padding:24px; font-size:14px; line-height:1.6;">{!! nl2br(e($text)) !!}</td>
    </tr>
    <tr>
      <td style="padding:16px 24px; font-size:12px; color:#a1acb8; border-top:1px solid #eceef1;">
        {{ collect([config('gym.name'), config('gym.address'), config('gym.phone')])->filter()->implode(' · ') }}
      </td>
    </tr>
  </table>
</body>
</html>
