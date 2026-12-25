<?php

namespace App\Controllers\Concerns;

/**
 * Answers the forms sent by background-forms.js, which shows the message in a toast. Without JavaScript,
 * the same answer is a redirect.
 */
trait AnswersForms
{
    /** The change was made. A warning means that something else needs attention. */
    protected function done(string $path, string $message, bool $warning = false)
    {
        $type = $warning ? 'warning' : 'success';
        if ($this->request->isAJAX()) {
            return $this->json(['success' => true, 'type' => $type, 'message' => $message, 'url' => site_url($path)]);
        }

        return redirect()->to(site_url($path))->with($type, $message);
    }

    /**
     * Nothing was changed. The typed values stay in the form.
     *
     * @param array<string, string> $errors Message by field, shown under each one instead of the toast.
     */
    protected function refuse(string $path, string $message, array $input = [], array $errors = [])
    {
        if ($this->request->isAJAX()) {
            return $this->json(['success' => false, 'message' => $message, 'errors' => $errors], 422);
        }

        return redirect()
            ->to(site_url($path))
            ->with('error', $message)
            ->with('form', $input);
    }

    private function json(array $payload, int $status = 200)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setJSON($payload + ['csrfName' => csrf_token(), 'csrfToken' => csrf_hash()]);
    }
}
