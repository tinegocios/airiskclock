<?php

namespace App\Controllers;

use App\Models\NewsletterModel;
use App\Models\NewsletterSubscriberModel;
use CodeIgniter\HTTP\RedirectResponse;

class Newsletter extends BaseController
{
    private NewsletterModel $newsletterModel;
    private NewsletterSubscriberModel $subscriberModel;

    private array $topicLibrary = [
        'tecnologia' => 'Tecnología',
        'productividad' => 'Productividad',
        'negocios' => 'Negocios',
        'mercados' => 'Mercados',
        'salud' => 'Salud',
        'marketing' => 'Marketing',
    ];

    private array $sampleHeadlines = [
        'Tendencias de automatización para equipos remotos.',
        'Cinco ideas de newsletter que aumentan lectores en la primera semana.',
        'Checklist práctico: cómo lanzar un boletín con una entrega diaria sin esfuerzo.',
        'Dato rápido: qué contenidos abren mejor según la hora de lectura.',
        'Plantilla de rutina semanal para producir información útil con IA local.',
    ];

    public function __construct()
    {
        $this->newsletterModel = new NewsletterModel();
        $this->subscriberModel = new NewsletterSubscriberModel();
    }

    public function index(): string
    {
        $latest = $this->newsletterModel
            ->where('status', 'sent')
            ->orderBy('generated_at', 'DESC')
            ->first();

        if (!$latest) {
            $latest = $this->generateLocalNewsletter('weekly', true);
        }

        return view('newsletter/index', [
            'pageTitle' => 'AI Catastrophic Risk Index',
            'pageScript' => 'newsletter/index.js',
            'hideChrome' => true,
            'latestPublication' => $latest,
        ]);
    }

    public function latest(): object
    {
        if (!$this->request->isAJAX()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Endpoint solo para AJAX',
            ], 403);
        }

        $frequency = $this->request->getGet('frequency') ?? 'weekly';
        if (!$this->isValidFrequency($frequency)) {
            $frequency = 'weekly';
        }

        $newsletter = $this->newsletterModel
            ->where('frequency', $frequency)
            ->where('status', 'sent')
            ->orderBy('generated_at', 'DESC')
            ->first();

        if (!$newsletter) {
            $newsletter = $this->generateLocalNewsletter($frequency);
        }

        return $this->jsonResponse([
            'success' => true,
            'newsletter' => $newsletter,
        ]);
    }

    public function subscribe(): object
    {
        if (!$this->request->isAJAX()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Endpoint solo para AJAX',
            ], 403);
        }

        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $payload = [
            'name' => trim((string) ($data['name'] ?? '')),
            'email' => strtolower(trim((string) ($data['email'] ?? ''))),
            'frequency' => 'weekly',
            'topics' => null,
            'is_active' => 1,
        ];

        $payload['frequency'] = 'weekly';

        if (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Correo inválido',
            ], 422);
        }

        if (strlen($payload['name']) > 140) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'El nombre es demasiado largo.',
            ], 422);
        }

        $exists = $this->subscriberModel->where('email', $payload['email'])->first();
        if ($exists) {
            $this->subscriberModel->update($exists['id'], $payload);
            $welcomeSent = $this->sendLatestPublicationToSubscriber($payload['email']);
            return $this->jsonResponse([
                'success' => true,
                'message' => $welcomeSent
                    ? 'Preferencias actualizadas. Reenviamos la última publicación.'
                    : 'Preferencias actualizadas. Tu edición llegará en la siguiente entrega.',
            ]);
        }

        $this->subscriberModel->insert($payload);
        $welcomeSent = $this->sendLatestPublicationToSubscriber($payload['email']);
        return $this->jsonResponse([
            'success' => true,
            'message' => $welcomeSent
                ? 'Suscripción guardada. Te enviamos la última edición publicada.'
                : 'Suscripción guardada. Recibirás la siguiente edición semanal.',
        ]);
    }

    public function regenerate(): RedirectResponse
    {
        $frequency = 'weekly';
        $this->generateLocalNewsletter($frequency, true);

        return redirect()->to('/')->with('success', 'Newsletter regenerado con contenido nuevo.');
    }

    public function generateFromCron(): object
    {
        $frequency = $this->request->getGet('frequency') ?? 'weekly';
        if (!$this->isValidFrequency($frequency)) {
            $frequency = 'weekly';
        }

        $newsletter = $this->generateLocalNewsletter($frequency, true);
        $subscribers = $this->subscriberModel
            ->where('is_active', 1)
            ->where('frequency', $frequency)
            ->findAll();

        $sentCount = 0;
        foreach ($subscribers as $subscriber) {
            $sentCount += (int) $this->simulateZavuDelivery($subscriber['email'], $newsletter['subject'], $newsletter['content_html']);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => "Se generó el boletín {$frequency} y se envió a {$sentCount} suscriptores.",
            'newsletter_id' => $newsletter['id'] ?? null,
            'sent' => $sentCount,
        ]);
    }

    private function isValidFrequency(string $frequency): bool
    {
        return $frequency === 'weekly';
    }

    private function sendLatestPublicationToSubscriber(string $email): bool
    {
        $newsletter = $this->newsletterModel
            ->where('frequency', 'weekly')
            ->where('status', 'sent')
            ->orderBy('generated_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->first();

        if (!$newsletter || empty($newsletter['content_html'])) {
            log_message('warning', 'No se encontró newsletter semanal enviado para enviar a: ' . $email);
            return false;
        }

        $subject = (string) ($newsletter['subject'] ?? 'Última edición de AI Catastrophic Risk Index');
        $content = (string) $newsletter['content_html'];

        return $this->simulateZavuDelivery($email, $subject, $content);
    }

    private function generateLocalNewsletter(string $frequency, bool $save = false): array
    {
        $dateText = 'Resumen de la semana (' . date('d M Y') . ')';

        $headings = $this->sampleHeadlines;
        shuffle($headings);

        $topics = array_slice($headings, 0, 3);
        $sections = [];

        foreach ($topics as $index => $topic) {
            $sections[] = [
                'title' => $topic,
                'summary' => 'Idea práctica: convertir ' . strtolower(trim($topic, '.')) .
                    ' en tres acciones medibles para tu audiencia.',
                'cta' => 'Acción recomendada: comparte en 60 segundos un tip claro.',
                'rank' => $index + 1,
            ];
        }

        $contentHtml = '<div class="newsletter-preview">';
        $contentHtml .= '<p class="text-muted">Fecha: ' . date('d/m/Y') . '</p>';

        foreach ($sections as $section) {
            $contentHtml .= '<article class="mb-4">';
            $contentHtml .= '<h5>#' . $section['rank'] . ' ' . esc($section['title']) . '</h5>';
            $contentHtml .= '<p>' . esc($section['summary']) . '</p>';
            $contentHtml .= '<p class="small text-secondary"><strong>Acción:</strong> ' . esc($section['cta']) . '</p>';
            $contentHtml .= '</article>';
        }

        $contentHtml .= '</div>';

        $data = [
            'subject' => 'AI Catastrophic Risk Index — ' . $dateText,
            'frequency' => $frequency,
            'content_json' => json_encode(['sections' => $sections], JSON_UNESCAPED_UNICODE),
            'content_html' => $contentHtml,
            'status' => 'sent',
            'generated_at' => date('Y-m-d H:i:s'),
        ];

        if ($save) {
            $this->newsletterModel->insert($data);
            $id = $this->newsletterModel->getInsertID();
            $data['id'] = $id;
        }

        return $data;
    }

    private function simulateZavuDelivery(string $to, string $subject, string $html): bool
    {
        $zavuToken = env('zavu.token');
        $zavuEndpoint = env('zavu.endpoint');
        $zavuChannel = (string) env('zavu.channel');
        $zavuReplyTo = (string) env('zavu.reply_to');

        if ($zavuChannel === '') {
            $zavuChannel = 'email';
        }

        if (empty($zavuToken) || empty($zavuEndpoint)) {
            log_message('info', 'Newsletter simulado (sin Zavu configurado) para: ' . $to . ' – ' . $subject);
            return true;
        }

        $text = trim(strip_tags((string) $html));
        if ($text === '') {
            $text = $subject;
        }

        if (mb_strlen($text, 'UTF-8') > 1500) {
            $text = mb_substr($text, 0, 1497, 'UTF-8') . '...';
        }

        $htmlBody = (string) $html;
        if ($htmlBody === '') {
            $htmlBody = '<p>' . esc($subject) . '</p>';
        }

        $payload = [
            'to' => $to,
            'channel' => $zavuChannel,
            'messageType' => 'text',
            'subject' => $subject,
            'text' => $text,
        ];

        if ($htmlBody !== '') {
            $payload['htmlBody'] = $htmlBody;
        }

        if ($zavuReplyTo !== '') {
            $payload['replyTo'] = $zavuReplyTo;
        }

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($payloadJson === false) {
            log_message('error', 'No se pudo serializar el payload de Zavu para: ' . $to);
            return false;
        }

        $curl = curl_init($zavuEndpoint);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $zavuToken,
            ],
            CURLOPT_POSTFIELDS => $payloadJson,
            CURLOPT_TIMEOUT => 8,
        ]);

        $response = curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false || $httpCode < 200 || $httpCode >= 300) {
            log_message('error', 'Fallo al intentar enviar por Zavu a ' . $to . '. HTTP:' . $httpCode);
            return false;
        }

        return true;
    }
}
