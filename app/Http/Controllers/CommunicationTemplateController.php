<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommunicationTemplate\StoreRequest;
use App\Http\Requests\CommunicationTemplate\UpdateRequest;
use App\Models\Communication;
use App\Models\CommunicationTemplate;
use App\Support\CommunicationTemplateTokens;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunicationTemplateController extends Controller
{
    /**
     * List templates with optional channel filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $channel = $request->query('channel');

        $query = CommunicationTemplate::query()->orderBy('channel')->orderBy('name');

        if ($channel) {
            $query->where('channel', $channel);
        }

        $templates = $query->get()->map(fn (CommunicationTemplate $template) => $this->formatTemplate($template));

        return response()->json([
            'status' => true,
            'data' => $templates,
        ]);
    }

    /**
     * Store a newly created communication template.
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $payload = $request->validatedPayload();

        $template = CommunicationTemplate::create($payload);

        return response()->json([
            'status' => true,
            'message' => 'Template created successfully.',
            'data' => $this->formatTemplate($template),
        ], 201);
    }

    /**
     * Update an existing template.
     */
    public function update(UpdateRequest $request, $id): JsonResponse
    {
        $communicationTemplate = CommunicationTemplate::findOrFail($id);
        $payload = $request->validatedPayload($communicationTemplate);

        $communicationTemplate->fill($payload);
        $communicationTemplate->save();

        return response()->json([
            'status' => true,
            'message' => 'Template updated successfully.',
            'data' => $this->formatTemplate($communicationTemplate->fresh()),
        ]);
    }

    /**
     * Remove a template from storage.
     */
    public function destroy($id): JsonResponse
    {
        $communicationTemplate = CommunicationTemplate::findOrFail($id);
        $isInUse = Communication::where('template_id', $communicationTemplate->id)->exists();

        if ($isInUse) {
            return response()->json([
                'status' => false,
                'message' => 'Template cannot be deleted because it is used by existing communications.',
            ], 409);
        }

        $communicationTemplate->delete();

        return response()->json([
            'status' => true,
            'message' => 'Template deleted successfully.',
        ]);
    }

    /**
     * Retrieve available template tokens grouped by channel.
     */
    public function tokens(Request $request): JsonResponse
    {
        $channel = $request->query('channel');
        $channels = CommunicationTemplateTokens::channels();

        if ($channel) {
            if (!CommunicationTemplateTokens::isChannelSupported($channel)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unsupported channel.',
                ], 422);
            }

            $tokens = [
                $channel => CommunicationTemplateTokens::forChannel($channel),
            ];
        } else {
            $tokens = CommunicationTemplateTokens::grouped();
        }

        return response()->json([
            'status' => true,
            'data' => [
                'channels' => $channels,
                'tokens' => $tokens,
            ],
        ]);
    }

    /**
     * Format template data for API responses.
     */
    protected function formatTemplate(CommunicationTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'channel' => $template->channel,
            'template_language' => $template->template_language,
            'subject' => $template->subject,
            'body' => $template->body,
            'provider_template_name' => $template->provider_template_name,
            'variables' => $template->variableList(),
            'is_active' => (bool) $template->is_active,
            'created_at' => $template->created_at?->toISOString(),
            'updated_at' => $template->updated_at?->toISOString(),
        ];
    }
}
