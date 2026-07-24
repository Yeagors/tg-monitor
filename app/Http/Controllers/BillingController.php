<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PaymentRequest;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\SubscriptionService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

/**
 * HTTP-эндпоинты оплаты: страница с QR/статусом, поллинг, подтверждение
 * симулятора и вебхук T-Bank.
 */
final class BillingController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $service,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    /**
     * Страница оплаты: QR-код и статус платежа
     */
    public function show(Request $request, PaymentRequest $payment): View
    {
        $this->authorizePayment($request, $payment);

        return view('billing.show', [
            'payment' => $payment,
            'qrSvg' => $this->renderQrSvg((string) ($payment->qr_payload ?? $payment->qr_url ?? '')),
            'isFake' => $payment->isFake(),
        ]);
    }

    /**
     * Поллинг статуса платежа (JSON)
     */
    public function status(Request $request, PaymentRequest $payment): JsonResponse
    {
        $this->authorizePayment($request, $payment);

        if (! $payment->isFake() && $payment->isPending()) {
            try {
                $this->gateways->make($payment->gateway)->refreshStatus($payment);
                $payment->refresh();
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'id' => $payment->id,
            'status' => $payment->status->value,
            'status_label' => $payment->status->label(),
            'confirmed_at' => $payment->confirmed_at?->format('d.m.Y H:i:s'),
        ]);
    }

    /**
     * Подтверждение симулятора: переход по QR/кнопке активирует подписку
     */
    public function confirmFake(Request $request, PaymentRequest $payment): RedirectResponse
    {
        $this->authorizePayment($request, $payment);

        if (! $payment->isFake()) {
            abort(404);
        }
        if ($payment->isPending()) {
            $this->service->confirm($payment);
        }

        return redirect()->route('billing.show', $payment)->with('status', 'Оплата прошла, подписка активирована.');
    }

    /**
     * Вебхук T-Bank: уведомления о статусе платежа
     */
    public function webhookTBank(Request $request): Response
    {
        try {
            $this->gateways->make('tbank')->handleWebhook($request->all(), $request->getContent());
        } catch (Throwable $e) {
            report($e);
        }

        // T-Bank ожидает тело "OK".
        return response('OK');
    }

    /**
     * Проверяет, что платёж принадлежит текущему пользователю
     */
    private function authorizePayment(Request $request, PaymentRequest $payment): void
    {
        if ($payment->user_id !== $request->user()?->id) {
            abort(403, 'Чужой платёж.');
        }
    }

    /**
     * Рендерит QR-код из строки в SVG
     */
    private function renderQrSvg(string $payload): string
    {
        if ($payload === '') {
            return '';
        }

        try {
            $renderer = new ImageRenderer(new RendererStyle(360, 1), new SvgImageBackEnd);

            return (new Writer($renderer))->writeString($payload);
        } catch (Throwable $e) {
            report($e);

            return '';
        }
    }
}
