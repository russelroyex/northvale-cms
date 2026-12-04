<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $wrap = fn (string $inner) => <<<HTML
<div style="background:#F2F0EA;padding:32px 16px;font-family:Arial,Helvetica,sans-serif;color:#0B1320">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-top:4px solid #D4A24C">
    <div style="padding:24px 28px;background:#1B3150;color:#F2F0EA;font-size:18px;font-weight:bold;letter-spacing:.3px">{{site_name}}</div>
    <div style="padding:28px;font-size:15px;line-height:1.6">$inner</div>
    <div style="padding:16px 28px;font-size:12px;color:#6B7584;border-top:1px solid #E6E3DA">{{site_name}} · {{site_url}}</div>
  </div>
</div>
HTML;
        $templates = [
            'lead_notification' => [
                'name' => 'New enquiry notification',
                'description' => 'Sent to the notification recipients when the contact form is submitted.',
                'subject' => 'New enquiry from {{name}}',
                'body' => $wrap('<p style="margin:0 0 16px">You have a new enquiry from the website.</p>
<table style="width:100%;border-collapse:collapse;font-size:14px">
<tr><td style="padding:6px 0;color:#6B7584;width:120px">Name</td><td style="padding:6px 0">{{name}}</td></tr>
<tr><td style="padding:6px 0;color:#6B7584">Email</td><td style="padding:6px 0">{{email}}</td></tr>
<tr><td style="padding:6px 0;color:#6B7584">Company</td><td style="padding:6px 0">{{company}}</td></tr>
<tr><td style="padding:6px 0;color:#6B7584">Phone</td><td style="padding:6px 0">{{phone}}</td></tr>
<tr><td style="padding:6px 0;color:#6B7584">Interest</td><td style="padding:6px 0">{{service}}</td></tr>
<tr><td style="padding:6px 0;color:#6B7584">Budget</td><td style="padding:6px 0">{{budget}}</td></tr>
</table>
<p style="margin:16px 0 6px;color:#6B7584;font-size:13px">Message</p>
<p style="margin:0;white-space:pre-line">{{message}}</p>
<p style="margin:24px 0 0"><a href="{{admin_url}}" style="background:#1B3150;color:#ffffff;text-decoration:none;padding:10px 18px;display:inline-block">Open in admin</a></p>'),
            ],
            'lead_autoreply' => [
                'name' => 'Enquiry auto-reply',
                'description' => 'Sent to the visitor after they submit the contact form (if the auto-responder is on).',
                'subject' => 'Thanks, {{first_name}} — we received your message',
                'body' => $wrap('<p style="margin:0 0 14px">Hi {{first_name}},</p>
<p style="margin:0 0 14px">Thank you for contacting {{site_name}}. A partner will reply within one business day.</p>
<p style="margin:0 0 6px;color:#6B7584;font-size:13px">Your message</p>
<p style="margin:0 0 18px;white-space:pre-line;border-left:3px solid #D4A24C;padding-left:12px">{{message}}</p>
<p style="margin:0">Kind regards,<br>{{site_name}}</p>'),
            ],
            'newsletter_welcome' => [
                'name' => 'Newsletter welcome',
                'description' => 'Sent when someone subscribes to the newsletter.',
                'subject' => 'Welcome to the {{site_name}} newsletter',
                'body' => $wrap('<p style="margin:0 0 14px">Thanks for subscribing.</p><p style="margin:0">You will receive one considered note a month. You can unsubscribe at any time by replying to this email.</p>'),
                'is_active' => false,
            ],
        ];
        foreach ($templates as $key => $t) {
            EmailTemplate::firstOrCreate(['key' => $key], $t + ['is_active' => true]);
        }
    }
}
