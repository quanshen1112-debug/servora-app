<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Services\AiClient;
use App\Services\IssueFinder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * "Find the cause" page: the customer describes a problem and the AI suggests likely causes
 * and the right service. The summary is remembered for two hours and pre-filled when the
 * customer messages a provider.
 */
class DiagnoseController extends Controller
{
    public function index(Request $request)
    {
        $q      = trim((string) $request->query('q', ''));
        $result = null;
        $error  = null;

        if ($q !== '') {
            $check = Validator::make(['q' => $q], ['q' => ['string', 'min:6', 'max:600']], [
                'q.min' => 'Please describe the problem in a little more detail (at least 6 characters).',
                'q.max' => 'Please keep it under 600 characters.',
            ]);

            if ($check->fails()) {
                $error = $check->errors()->first('q');
            } else {
                $result = IssueFinder::diagnose($q);

                // Remember the summary so it can be pre-filled when messaging a provider.
                $message = $result['brief'] !== '' ? $result['brief'] : IssueFinder::clean($q);
                if ($result['source'] === 'ai') {
                    $message .= "\n\n(Possible causes suggested by Servora AI. Not a confirmed diagnosis.)";
                }

                $request->session()->put('issue_brief', [
                    'message'  => $message,
                    'skill_id' => $result['skill_id'],
                    'at'       => now()->timestamp,
                ]);
            }
        }

        $provider = AiClient::providerFor('diagnose');

        return view('diagnose.index', [
            'q'        => $q,
            'result'   => $result,
            'error'    => $error,
            'aiOn'     => config('servora.ai.diagnose_enabled', true) && AiClient::available($provider),
            'provider' => $provider,
            'skills'   => Skill::orderBy('name')->get(),
        ]);
    }
}
