# WhatsApp API Integration Setup Guide

This guide explains how to set up WhatsApp API integration for the Communication module.

## Supported Providers

The system supports three WhatsApp API providers:

1. **Twilio** - Recommended for quick setup
2. **WhatsApp Business API (Meta)** - Official WhatsApp Business solution
3. **Green API** - Alternative provider

## Configuration

### 1. Twilio Setup (Recommended for Testing)

1. Sign up for a Twilio account at https://www.twilio.com
2. Get your Account SID and Auth Token from the Twilio Console
3. Enable WhatsApp Sandbox or get a WhatsApp Business number
4. Add to your `.env` file:

```env
WHATSAPP_PROVIDER=twilio
TWILIO_ACCOUNT_SID=your_account_sid
TWILIO_AUTH_TOKEN=your_auth_token
TWILIO_WHATSAPP_FROM=whatsapp:+14155238886
```

### 2. WhatsApp Business API (Meta) Setup

1. Create a Meta Business account
2. Set up a WhatsApp Business Account
3. Get your Phone Number ID and Access Token
4. Add to your `.env` file:

```env
WHATSAPP_PROVIDER=whatsapp_business
WHATSAPP_PHONE_NUMBER_ID=your_phone_number_id
WHATSAPP_ACCESS_TOKEN=your_access_token
WHATSAPP_WEBHOOK_VERIFY_TOKEN=your_secure_token
```

### 3. Green API Setup

1. Sign up at https://green-api.com
2. Get your Instance ID and API Token
3. Add to your `.env` file:

```env
WHATSAPP_PROVIDER=green_api
GREEN_API_INSTANCE_ID=your_instance_id
GREEN_API_TOKEN=your_api_token
```

## Webhook Setup

To receive delivery status updates, configure webhooks:

### For Twilio:
1. Go to Twilio Console > WhatsApp > Sandbox Settings
2. Set webhook URL: `https://yourdomain.com/api/webhooks/whatsapp`
3. Set HTTP method: POST

### For WhatsApp Business API:
1. Go to Meta for Developers > Your App > WhatsApp > Configuration
2. Set webhook URL: `https://yourdomain.com/api/webhooks/whatsapp`
3. Set verify token (same as `WHATSAPP_WEBHOOK_VERIFY_TOKEN` in .env)
4. Subscribe to `messages` events

### For Green API:
1. Configure webhook in Green API dashboard
2. Set webhook URL: `https://yourdomain.com/api/webhooks/whatsapp`

## Queue Configuration

WhatsApp messages are sent asynchronously using Laravel queues. Make sure your queue worker is running:

```bash
php artisan queue:work
```

Or use a process manager like Supervisor for production.

## Usage

1. Create a communication with type "WhatsApp"
2. Select recipients (customers/employees with phone numbers)
3. Enter subject and message
4. Click "Send Now" or schedule for later
5. Messages will be queued and sent automatically
6. Delivery status will be updated via webhooks

## Testing

For testing with Twilio Sandbox:
1. Join the sandbox by sending the join code to the Twilio WhatsApp number
2. Use your phone number to test sending messages
3. Check logs for delivery status

## Troubleshooting

- Check queue logs: `storage/logs/laravel.log`
- Verify API credentials in `.env`
- Ensure queue worker is running
- Check webhook URL is accessible
- Verify phone numbers are in correct format (with country code)

## Notes

- Phone numbers must include country code (e.g., +1234567890)
- Messages are limited by provider rate limits
- Some providers require message templates for initial messages
- Delivery status updates depend on webhook configuration
- WhatsApp templates can be managed from Communication Settings and must be selected when sending messages

