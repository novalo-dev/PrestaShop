<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace PrestaShop\PrestaShop\Core\Security\TwoFactor;

use TCPDF2DBarcode;

/**
 * Draws the QR code an authenticator application scans. It is drawn by the shop itself, with
 * the barcode library already shipped for PDFs: the secret it holds must never be sent to a
 * QR code service.
 */
final class ProvisioningQrCode
{
    public function toSvgDataUri(string $provisioningUri): string
    {
        $svg = (new TCPDF2DBarcode($provisioningUri, 'QRCODE,M'))->getBarcodeSVGcode(4, 4, 'black');

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
