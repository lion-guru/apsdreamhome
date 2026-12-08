<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Ticket Status Updated</title></head>
<body style="margin:0;padding:0;background-color:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#333">
<table role="presentation" width="100%" style="background-color:#f4f6fb;padding:24px 0">
  <tr><td align="center">
    <table role="presentation" width="600" style="background:#ffffff;border-radius:8px;padding:32px">
      <tr><td>
        <h2 style="margin-top:0;color:#333">Your support ticket status changed</h2>
        <p>Dear {{user_name}},</p>
        <p>The status of your support ticket <strong>#{{ticket_id}}</strong> ({{subject}}) has been updated to <strong>{{status_label}}</strong>.</p>
        <p>You can view your ticket and any replies from your account:</p>
        <p><a href="{{ticket_url}}" style="background:#6366f1;color:#ffffff;padding:10px 18px;border-radius:6px;text-decoration:none;display:inline-block">View my ticket</a></p>
        <p style="color:#666;font-size:13px">If you did not raise this ticket, please contact our support desk.</p>
        <p style="color:#666;font-size:13px">— APS Dream Home Support</p>
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
