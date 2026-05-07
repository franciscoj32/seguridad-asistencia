<?php

namespace App\Services;

use App\Models\OperationalAlert;
use App\Models\Post;
use App\Models\Site;
use Illuminate\Validation\ValidationException;

class OperationalAlertValidator
{
    public function validate(OperationalAlert $alert): void
    {
        if ($alert->site_id) {
            $site = Site::query()->find($alert->site_id);

            if (! $site) {
                throw ValidationException::withMessages([
                    'site_id' => 'La sede seleccionada no existe.',
                ]);
            }

            if ((int) $site->company_id !== (int) $alert->company_id) {
                throw ValidationException::withMessages([
                    'site_id' => 'La sede debe pertenecer a la misma empresa de la alerta.',
                ]);
            }
        }

        if ($alert->post_id) {
            $post = Post::query()->find($alert->post_id);

            if (! $post) {
                throw ValidationException::withMessages([
                    'post_id' => 'El puesto seleccionado no existe.',
                ]);
            }

            if ((int) $post->company_id !== (int) $alert->company_id) {
                throw ValidationException::withMessages([
                    'post_id' => 'El puesto debe pertenecer a la misma empresa de la alerta.',
                ]);
            }

            if ($alert->site_id && (int) $post->site_id !== (int) $alert->site_id) {
                throw ValidationException::withMessages([
                    'post_id' => 'El puesto seleccionado no pertenece a la sede indicada.',
                ]);
            }
        }
    }
}
