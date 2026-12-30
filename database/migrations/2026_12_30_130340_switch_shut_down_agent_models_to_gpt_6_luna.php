<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const REPLACEMENT = 'gpt-6-luna';

    /**
     * Models that are shut down or have a shutdown date, without their dated suffix.
     */
    private const SHUT_DOWN = '/^(gpt-3\.5.*|gpt-4.*|gpt-5(-mini|-nano|-pro|-codex|-chat-latest)?|gpt-5\.1(-.*)?|gpt-5\.2-(codex|chat-latest)|gpt-5\.3-(codex|chat-latest)|gpt-5\.4-(nano|cyber)|gpt-5\.5-cyber-preview|o\d.*)$/';

    /**
     * Switch the models saved on agents to the replacement model.
     */
    public function up(): void
    {
        foreach (DB::table('agent_configs')->get(['id', 'allowed_models', 'monitoring_model']) as $agent) {
            $changes = [];

            $allowedModels = json_decode($agent->allowed_models ?? '[]', true) ?: [];
            $newAllowedModels = array_values(array_unique(array_map($this->replace(...), $allowedModels)));

            if ($newAllowedModels !== $allowedModels) {
                $changes['allowed_models'] = json_encode($newAllowedModels);
            }

            if ($agent->monitoring_model && $this->replace($agent->monitoring_model) !== $agent->monitoring_model) {
                $changes['monitoring_model'] = self::REPLACEMENT;
            }

            if ($changes !== []) {
                DB::table('agent_configs')->where('id', $agent->id)->update($changes);
            }
        }
    }

    /**
     * The previous models are not kept, so this cannot be reversed.
     */
    public function down(): void {}

    private function replace(string $model): string
    {
        $baseModel = preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', $model);

        return preg_match(self::SHUT_DOWN, $baseModel) ? self::REPLACEMENT : $model;
    }
};
