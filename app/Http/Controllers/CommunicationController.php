<?php

namespace App\Http\Controllers;

use App\Http\Requests\Communication\StoreRequest;
use App\Http\Requests\Communication\UpdateRequest;
use App\Http\Resources\Communication\CommunicationResource;
use App\Jobs\SendEmailMessage;
use App\Jobs\SendWhatsAppMessage;
use App\Models\Communication;
use App\Models\CommunicationRecipient;
use App\Models\CommunicationTemplate;
use App\Models\Customer;
use App\Models\Employee;
use App\Services\EmailService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommunicationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Communication::query();

        // Apply filters
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('recipient_type')) {
            $query->where('recipient_type', $request->recipient_type);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        // Order by created_at desc
        $query->orderBy('created_at', 'desc');

        $communications = $query->get();

        return response()->json([
            'status' => true,
            'communications' => CommunicationResource::collection($communications),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Validate WhatsApp configuration before creating communication
        if ($validated['send_immediately'] && $validated['type'] === 'WhatsApp') {
            $whatsAppService = app(WhatsAppService::class);
            
            if (!$whatsAppService->isConfigured()) {
                return response()->json([
                    'status' => false,
                    'message' => 'WhatsApp is not configured. Please configure WhatsApp settings in Communication Settings before sending messages.',
                ], 422);
            }
        }

        if ($validated['send_immediately'] && $validated['type'] === 'Email') {
            $emailService = app(EmailService::class);

            if (!$emailService->isEnabled()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Email channel is disabled. Please configure Email settings before sending messages.',
                ], 422);
            }
        }

        $communication = DB::transaction(function () use ($validated, $request) {
            $sendImmediately = $validated['send_immediately'] ?? true;

            $templatePayload = $this->prepareTemplateData([
                'type' => $validated['type'],
                'template_id' => $validated['template_id'] ?? null,
                'template_variables' => $validated['template_variables'] ?? [],
                'subject' => $validated['subject'] ?? null,
                'message' => $validated['message'] ?? null,
            ]);

            // Determine status
            $status = 'Draft';
            if ($sendImmediately) {
                $status = in_array($validated['type'], ['WhatsApp', 'Email'], true) ? 'Sending' : 'Sent';
            } elseif (!empty($validated['scheduled_at'])) {
                $status = 'Scheduled';
            }

            // Create communication
            $communication = Communication::create([
                'type' => $validated['type'],
                'recipient_type' => $validated['recipient_type'],
                'subject' => $templatePayload['subject'],
                'message' => $templatePayload['message'],
                'template_id' => $templatePayload['template']?->id,
                'template_variables' => $templatePayload['template_variables'],
                'send_immediately' => $sendImmediately,
                'scheduled_at' => $validated['scheduled_at'] ?? null,
                'status' => $status,
                'created_by' => $request->user()?->id,
            ]);

            // Collect recipient IDs
            $recipientIds = [];
            $totalRecipients = 0;

            // Add customers
            if (in_array($validated['recipient_type'], ['customers', 'both']) && !empty($validated['customer_ids'])) {
                $customers = Customer::whereIn('id', $validated['customer_ids'])->get();
                foreach ($customers as $customer) {
                    $recipientIds[] = [
                        'communication_id' => $communication->id,
                        'recipient_id' => $customer->id,
                        'recipient_type' => Customer::class,
                        'status' => 'pending',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $totalRecipients++;
                }
            }

            // Add employees
            if (in_array($validated['recipient_type'], ['employees', 'both']) && !empty($validated['employee_ids'])) {
                $employees = Employee::whereIn('id', $validated['employee_ids'])->get();
                foreach ($employees as $employee) {
                    $recipientIds[] = [
                        'communication_id' => $communication->id,
                        'recipient_id' => $employee->id,
                        'recipient_type' => Employee::class,
                        'status' => 'pending',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $totalRecipients++;
                }
            }

            // Bulk insert recipients
            if (!empty($recipientIds)) {
                CommunicationRecipient::insert($recipientIds);
            }
            $communication->update(['total_recipients' => $totalRecipients]);

            // If send immediately, dispatch messages
            if ($sendImmediately && $validated['type'] === 'WhatsApp') {
                // Configuration already validated above, dispatch messages
                $this->dispatchWhatsAppMessages($communication);
                // Don't mark as Sent immediately - let the job update status based on actual results
                $communication->update([
                    'status' => 'Sending',
                    'sent_at' => null, // Will be updated when messages are actually sent
                ]);
            } elseif ($sendImmediately && $validated['type'] === 'Email') {
                $this->dispatchEmailMessages($communication);
                $communication->update([
                    'status' => 'Sending',
                    'sent_at' => null,
                ]);
            } elseif ($sendImmediately) {
                // For other types (SMS, Push notifications, etc.) mark as sent immediately
                $communication->update([
                    'status' => 'Sent',
                    'sent_at' => now(),
                ]);
            }

            return $communication->load(['recipients', 'template']);
        });

        return response()->json([
            'status' => true,
            'message' => 'Communication created successfully',
            'communication' => new CommunicationResource($communication),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        $communication = Communication::findOrFail($id);
        $communication->load(['creator', 'template', 'recipients' => function ($query) {
            $query->with('recipient.user');
        }]);

        return response()->json([
            'status' => true,
            'communication' => new CommunicationResource($communication),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, $id): JsonResponse
    {
        $communication = Communication::findOrFail($id);
        // Don't allow updates if already sent
        if ($communication->status === 'Sent') {
            return response()->json([
                'status' => false,
                'message' => 'Cannot update a communication that has already been sent.',
            ], 422);
        }

        $validated = $request->validated();

        $communication = DB::transaction(function () use ($communication, $validated) {
            $finalType = $validated['type'] ?? $communication->type;
            $sendImmediately = $validated['send_immediately'] ?? $communication->send_immediately;
            $scheduledAt = array_key_exists('scheduled_at', $validated)
                ? $validated['scheduled_at']
                : $communication->scheduled_at;

            $templatePayload = $this->prepareTemplateData([
                'type' => $finalType,
                'template_id' => $validated['template_id'] ?? $communication->template_id,
                'template_variables' => $validated['template_variables'] ?? $communication->template_variables ?? [],
                'subject' => $validated['subject'] ?? $communication->subject,
                'message' => $validated['message'] ?? $communication->message,
            ], $communication->template);

            $updateData = [];

            foreach (['type', 'recipient_type', 'send_immediately', 'scheduled_at', 'status'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $updateData[$field] = $validated[$field];
                }
            }

            $updateData['subject'] = $templatePayload['subject'];
            $updateData['message'] = $templatePayload['message'];
            $updateData['template_id'] = $templatePayload['template']?->id;
            $updateData['template_variables'] = $templatePayload['template_variables'];

            if (!isset($validated['status'])) {
                if ($sendImmediately) {
                    if (in_array($finalType, ['WhatsApp', 'Email'], true)) {
                        $updateData['status'] = 'Sending';
                        $updateData['sent_at'] = null;
                    } else {
                        $updateData['status'] = 'Sent';
                        $updateData['sent_at'] = now();
                    }
                } elseif ($scheduledAt) {
                    $updateData['status'] = 'Scheduled';
                    $updateData['sent_at'] = null;
                } else {
                    $updateData['status'] = 'Draft';
                    $updateData['sent_at'] = null;
                }
            }

            $communication->update($updateData);

            // Update recipients if provided
            if (isset($validated['customer_ids']) || isset($validated['employee_ids'])) {
                // Delete existing recipients
                $communication->recipients()->delete();

                $recipientIds = [];
                $totalRecipients = 0;

                // Add customers
                if (!empty($validated['customer_ids'])) {
                    $customers = Customer::whereIn('id', $validated['customer_ids'])->get();
                    foreach ($customers as $customer) {
                        $recipientIds[] = [
                            'communication_id' => $communication->id,
                            'recipient_id' => $customer->id,
                            'recipient_type' => Customer::class,
                            'status' => 'pending',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        $totalRecipients++;
                    }
                }

                // Add employees
                if (!empty($validated['employee_ids'])) {
                    $employees = Employee::whereIn('id', $validated['employee_ids'])->get();
                    foreach ($employees as $employee) {
                        $recipientIds[] = [
                            'communication_id' => $communication->id,
                            'recipient_id' => $employee->id,
                            'recipient_type' => Employee::class,
                            'status' => 'pending',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        $totalRecipients++;
                    }
                }

                if (!empty($recipientIds)) {
                    CommunicationRecipient::insert($recipientIds);
                }

                $communication->update(['total_recipients' => $totalRecipients]);
            }

            return $communication->load(['recipients', 'template']);
        });

        return response()->json([
            'status' => true,
            'message' => 'Communication updated successfully',
            'communication' => new CommunicationResource($communication),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        $communication = Communication::findOrFail($id);
        // Don't allow deletion if already sent
        if ($communication->status === 'Sent') {
            return response()->json([
                'status' => false,
                'message' => 'Cannot delete a communication that has already been sent.',
            ], 422);
        }

        $communication->delete();

        return response()->json([
            'status' => true,
            'message' => 'Communication deleted successfully',
        ]);
    }

    /**
     * Send a scheduled or draft communication.
     */
    public function send($id): JsonResponse
    {
        $communication = Communication::findOrFail($id);
        if (!$communication->canBeSent()) {
            return response()->json([
                'status' => false,
                'message' => 'This communication cannot be sent at this time.',
            ], 422);
        }

        // Validate WhatsApp configuration if type is WhatsApp
        if ($communication->type === 'WhatsApp') {
            $whatsAppService = app(WhatsAppService::class);
            
            if (!$whatsAppService->isConfigured()) {
                return response()->json([
                    'status' => false,
                    'message' => 'WhatsApp is not configured. Please configure WhatsApp settings in Communication Settings before sending messages.',
                ], 422);
            }
            
            // Dispatch WhatsApp messages
            $this->dispatchWhatsAppMessages($communication);
            
            // Update status to Sending (will be updated by jobs when actually sent)
            $communication->update([
                'status' => 'Sending',
                'sent_at' => null,
            ]);
        } elseif ($communication->type === 'Email') {
            $emailService = app(EmailService::class);

            if (!$emailService->isEnabled()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Email channel is disabled. Please configure Email settings before sending messages.',
                ], 422);
            }

            $this->dispatchEmailMessages($communication);

            $communication->update([
                'status' => 'Sending',
                'sent_at' => null,
            ]);
        } else {
            // For other types, mark as sent immediately
            $communication->update([
                'status' => 'Sent',
                'sent_at' => now(),
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Communication sent successfully',
            'communication' => new CommunicationResource($communication->fresh()->load(['template', 'recipients'])),
        ]);
    }

    /**
     * Dispatch WhatsApp messages for all recipients
     */
    protected function dispatchWhatsAppMessages(Communication $communication): void
    {
        $communication->loadMissing('template');
        $recipients = $communication->recipients()->where('status', 'pending')->get();

        foreach ($recipients as $recipient) {
            SendWhatsAppMessage::dispatch($recipient);
        }
    }

    /**
     * Dispatch Email messages for all recipients
     */
    protected function dispatchEmailMessages(Communication $communication): void
    {
        $communication->loadMissing('template');
        $recipients = $communication->recipients()->where('status', 'pending')->get();

        foreach ($recipients as $recipient) {
            SendEmailMessage::dispatch($recipient);
        }
    }

    /**
     * Prepare template data (subject, message, variables) for storage.
     *
     * @param  array  $data
     * @param  CommunicationTemplate|null  $currentTemplate
     */
    protected function prepareTemplateData(array $data, ?CommunicationTemplate $currentTemplate = null): array
    {
        $type = $data['type'] ?? $currentTemplate?->channel;
        $templateId = $data['template_id'] ?? $currentTemplate?->id;
        $subject = $data['subject'] ?? null;
        $message = $data['message'] ?? null;

        if (!$templateId) {
            return [
                'template' => null,
                'template_variables' => [],
                'subject' => $subject ?? '',
                'message' => $message ?? '',
            ];
        }

        $template = CommunicationTemplate::query()
            ->where('id', $templateId)
            ->where('is_active', true)
            ->first();

        if (!$template) {
            throw ValidationException::withMessages([
                'template_id' => 'Selected template is not available.',
            ]);
        }

        if ($type && $template->channel !== $type) {
            throw ValidationException::withMessages([
                'template_id' => 'Selected template cannot be used for ' . $type . ' communications.',
            ]);
        }

        $variables = $this->normalizeTemplateVariables($data['template_variables'] ?? [], $template);

        $hasVariableValues = !empty(array_filter($variables, fn ($value) => $value !== null && $value !== ''));

        $renderedSubject = $hasVariableValues ? $template->renderSubject($variables) : null;
        $renderedBody = $hasVariableValues ? $template->renderBody($variables) : null;

        if ($renderedSubject) {
            $subject = $renderedSubject;
        } elseif (!$subject) {
            $subject = $template->subject ?? $template->name;
        }

        if ($renderedBody) {
            $message = $renderedBody;
        } elseif (!$message) {
            $message = $template->body ?? '';
        }

        return [
            'template' => $template,
            'template_variables' => $variables,
            'subject' => $subject ?? '',
            'message' => $message ?? '',
        ];
    }

    /**
     * Normalize template variables payload into associative array.
     */
    protected function normalizeTemplateVariables($rawVariables, CommunicationTemplate $template): array
    {
        if (is_string($rawVariables)) {
            $decoded = json_decode($rawVariables, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $rawVariables = $decoded;
            }
        }

        if (!is_array($rawVariables)) {
            $rawVariables = [];
        }

        if (array_is_list($rawVariables)) {
            $rawVariables = collect($rawVariables)
                ->filter(fn ($item) => is_array($item) && isset($item['name']))
                ->mapWithKeys(fn ($item) => [$item['name'] => $item['value'] ?? null])
                ->all();
        }

        return array_filter($rawVariables, function ($value) {
            return $value !== null && $value !== '';
        });
    }
}
