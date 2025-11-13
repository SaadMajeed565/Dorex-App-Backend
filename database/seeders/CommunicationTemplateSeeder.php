<?php

namespace Database\Seeders;

use App\Models\CommunicationTemplate;
use Illuminate\Database\Seeder;

class CommunicationTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // WhatsApp template example
        CommunicationTemplate::updateOrCreate(
            [
                'channel' => 'WhatsApp',
                'provider_template_name' => 'account_alert',
            ],
            [
                'name' => 'Account Alert',
                'subject' => null,
                'body' => 'Hello {{customer.name}}, your account status is {{customer.status}}.',
                'template_language' => 'en_US',
                'variables' => [
                    [
                        'name' => 'customer.name',
                        'label' => 'Customer Name',
                        'required' => true,
                        'source' => 'recipient.user.name',
                    ],
                    [
                        'name' => 'customer.status',
                        'label' => 'Customer Status',
                        'required' => true,
                        'source' => 'recipient.user.status',
                        'default' => 'active',
                    ],
                ],
                'is_active' => true,
            ]
        );

        // Email template example
        CommunicationTemplate::updateOrCreate(
            [
                'channel' => 'Email',
                'name' => 'Welcome Email',
            ],
            [
                'provider_template_name' => null,
                'template_language' => 'en',
                'subject' => 'Welcome to our service, {{customer.name}}',
                'body' => "<p>Hi {{customer.name}},</p><p>Welcome to our service. We're excited to have you!</p><p>Regards,<br>{{creator.name}}</p>",
                'variables' => [
                    [
                        'name' => 'customer.name',
                        'label' => 'Customer Name',
                        'required' => false,
                        'source' => 'recipient.user.name',
                    ],
                    [
                        'name' => 'creator.name',
                        'label' => 'Sender Name',
                        'required' => false,
                        'source' => 'communication.creator.name',
                    ],
                ],
                'is_active' => true,
            ]
        );
    }
}

