const PDFDocument = require('pdfkit');
const QRCode = require('qrcode');

function hexToRgb(hex) {
  const clean = (hex || '#0b6b53').replace('#', '');
  const full = clean.length === 3 ? clean.split('').map(c => c + c).join('') : clean;
  const num = parseInt(full, 16);
  if (Number.isNaN(num)) return '#0b6b53';
  return `#${full}`;
}

/**
 * Draws a single A6 QR slip onto an existing PDFKit document page.
 */
async function drawQrSlipPage(doc, { store, order, uploadUrl }) {
  const qrBuffer = await QRCode.toBuffer(uploadUrl, {
    type: 'png',
    width: 360,
    margin: 1,
    color: { dark: '#0f1f2a', light: '#ffffff' }
  });

  const brand = hexToRgb(store.brandColor);

  doc.save();
  doc.roundedRect(12, 12, 273.64, 395.53, 12)
    .lineWidth(1.2)
    .dash(4, { space: 3 })
    .strokeColor('#b0bec5')
    .stroke();
  doc.restore();

  doc.roundedRect(24, 24, 249.64, 54, 10).fill(brand);
  doc.fillColor('#ffffff').font('Helvetica-Bold').fontSize(15)
    .text(store.name, 34, 37, { width: 229.64, align: 'center' });
  doc.font('Helvetica').fontSize(9)
    .text('UNBOXING PROOF SHIELD', 34, 57, { width: 229.64, align: 'center' });

  doc.fillColor('#0f1f2a').font('Helvetica-Bold').fontSize(13)
    .text('Scan Before You Open', 26, 94, { width: 245.64, align: 'center' });

  doc.roundedRect(78.82, 118, 140, 140, 10)
    .lineWidth(1)
    .strokeColor('#e2e8f0')
    .stroke();
  doc.image(qrBuffer, 88.82, 128, { width: 120, height: 120 });

  doc.fillColor('#334155').font('Helvetica').fontSize(9.5)
    .text(store.slipText, 28, 272, { width: 241.64, align: 'center', lineGap: 2 });

  doc.roundedRect(28, 314, 241.64, 44, 7).fill('#f4f7f9');
  doc.fillColor('#0f1f2a').font('Helvetica-Bold').fontSize(8)
    .text('1. Show sealed box   →   2. Open on camera   →   3. Show item', 32, 331, {
      width: 233.64,
      align: 'center'
    });

  doc.fillColor('#0f1f2a').font('Helvetica-Bold').fontSize(12)
    .text(`Order #${order.orderNumber}`, 28, 370, { width: 241.64, align: 'center' });
  doc.fillColor('#64748b').font('Helvetica').fontSize(7.5)
    .text(`${order.customerName}  •  No app download required  •  Max 60s`, 28, 387, {
      width: 241.64,
      align: 'center'
    });
}

/**
 * Generates an A6 (297.64 x 419.53 pt) printable QR slip PDF for a parcel.
 */
async function generateQrSlipPdf(res, { store, order, uploadUrl }) {
  const doc = new PDFDocument({
    size: [297.64, 419.53],
    margin: 22,
    info: { Title: `QR Slip - Order #${order.orderNumber}`, Author: store.name }
  });
  res.setHeader('Content-Type', 'application/pdf');
  res.setHeader('Content-Disposition', `inline; filename="qr-slip-order-${order.orderNumber}.pdf"`);
  doc.pipe(res);
  await drawQrSlipPage(doc, { store, order, uploadUrl });
  doc.end();
}

/**
 * Generates a multi-page Bulk A6 QR Slips PDF for printing multiple orders at once.
 */
async function generateBulkQrSlipsPdf(res, items) {
  const doc = new PDFDocument({
    size: [297.64, 419.53],
    margin: 22,
    autoFirstPage: false,
    info: { Title: 'Bulk QR Slips - Unboxing Proof Shield', Author: 'Unboxing Proof Shield' }
  });
  res.setHeader('Content-Type', 'application/pdf');
  res.setHeader('Content-Disposition', 'inline; filename="bulk-qr-slips.pdf"');
  doc.pipe(res);
  for (const item of items) {
    doc.addPage({ size: [297.64, 419.53], margin: 22 });
    await drawQrSlipPage(doc, item);
  }
  doc.end();
}

/**
 * Generates an A4 Evidence Report PDF (Pro+ plan feature) for Stripe/PayPal/Shopify chargeback disputes.
 */
async function generateEvidencePdf(res, { store, order, uploadUrl }) {
  const brand = hexToRgb(store.brandColor);
  const doc = new PDFDocument({
    size: 'A4',
    margin: 46,
    info: {
      Title: `Evidence Report - Order #${order.orderNumber}`,
      Author: 'Unboxing Proof Shield'
    }
  });

  res.setHeader('Content-Type', 'application/pdf');
  res.setHeader('Content-Disposition', `attachment; filename="evidence-order-${order.orderNumber}.pdf"`);
  doc.pipe(res);

  // Header bar
  doc.rect(0, 0, doc.page.width, 92).fill('#0c1b24');
  doc.fillColor('#3ccf9f').font('Helvetica-Bold').fontSize(10)
    .text('UNBOXING PROOF SHIELD  •  VERIFIED EVIDENCE REPORT', 46, 30);
  doc.fillColor('#ffffff').font('Helvetica-Bold').fontSize(22)
    .text(`Order #${order.orderNumber} Dispute Package`, 46, 48);

  let y = 122;
  doc.fillColor('#0f1f2a').font('Helvetica-Bold').fontSize(13).text('1. Order Summary', 46, y);
  y += 22;

  const rows = [
    ['Store', `${store.name} (${store.platform.toUpperCase()} — ${store.domain})`],
    ['Order Number', `#${order.orderNumber}`],
    ['Platform Order ID', order.platformOrderId || 'N/A'],
    ['Customer Name', order.customerName],
    ['Customer Email', order.customerEmail],
    ['Product(s)', order.product],
    ['Order Total', order.total],
    ['Order Date', order.orderDate],
    ['Proof Status', order.status]
  ];

  for (const [k, v] of rows) {
    doc.fillColor('#64748b').font('Helvetica-Bold').fontSize(10).text(k, 46, y, { width: 150 });
    doc.fillColor('#0f1f2a').font('Helvetica').fontSize(10).text(String(v), 205, y, { width: 340 });
    y += 18;
    doc.moveTo(46, y - 4).lineTo(549, y - 4).lineWidth(0.5).strokeColor('#e2e8f0').stroke();
  }

  y += 18;
  doc.fillColor('#0f1f2a').font('Helvetica-Bold').fontSize(13).text('2. Cryptographic Video & Consent Verification', 46, y);
  y += 22;

  if (order.video) {
    const vRows = [
      ['Video Recorded At (UTC)', order.video.recordedAt],
      ['Duration', `${order.video.durationSec || 0} seconds`],
      ['File Size', `${(order.video.sizeBytes / (1024 * 1024)).toFixed(2)} MB`],
      ['SHA-256 Integrity Hash', order.video.sha256 || 'N/A'],
      ['GDPR Consent Accepted', order.video.consentAcceptedAt || 'Yes'],
      ['Consent Client IP', order.video.consentIp || 'Recorded'],
      ['Retention Expires At', order.expiresAt || 'Per plan policy']
    ];
    for (const [k, v] of vRows) {
      doc.fillColor('#64748b').font('Helvetica-Bold').fontSize(9.5).text(k, 46, y, { width: 160 });
      doc.fillColor('#0f1f2a').font(k.includes('SHA') ? 'Courier' : 'Helvetica').fontSize(k.includes('SHA') ? 8 : 9.5)
        .text(String(v), 210, y, { width: 339 });
      y += 20;
    }

    y += 14;
    doc.roundedRect(46, y, 503, 56, 8).fill('#e6f5ef');
    doc.fillColor(brand).font('Helvetica-Bold').fontSize(11)
      .text('AUTHENTIC UNBOXING PROOF ON FILE', 62, y + 14);
    doc.fillColor('#1e293b').font('Helvetica').fontSize(9.5)
      .text(`Unique Customer Portal URL: ${uploadUrl}`, 62, y + 32, { width: 470 });
  } else {
    doc.roundedRect(46, y, 503, 66, 8).fill('#fdeae7');
    doc.fillColor('#b02a1b').font('Helvetica-Bold').fontSize(12)
      .text('NO UNBOXING PROOF SUBMITTED', 62, y + 16);
    doc.fillColor('#7f1d1d').font('Helvetica').fontSize(9.5)
      .text(
        'The customer did not submit an unboxing video via the unique QR link included with this shipment. ' +
        (order.flagReason ? `Flag reason: ${order.flagReason}.` : ''),
        62,
        y + 34,
        { width: 470 }
      );
  }

  doc.fillColor('#94a3b8').font('Helvetica').fontSize(8.5)
    .text(
      `Generated by Unboxing Proof Shield on ${new Date().toISOString()}  •  Plan: ${store.plan.toUpperCase()}`,
      46,
      780,
      { width: 503, align: 'center' }
    );

  doc.end();
}

module.exports = {
  generateQrSlipPdf,
  generateBulkQrSlipsPdf,
  generateEvidencePdf
};
