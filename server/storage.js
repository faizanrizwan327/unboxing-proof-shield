const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const { VIDEOS_DIR, CHUNKS_DIR, STORAGE_DRIVER } = require('./config');

/**
 * Storage provider abstraction.
 * Defaults to local disk storage with HTTP range streaming.
 * In production, set STORAGE_DRIVER=s3 and wire @aws-sdk/client-s3 in uploadBuffer / getReadStream.
 */
function ensureSessionDir(uploadId) {
  const safeId = uploadId.replace(/[^a-zA-Z0-9_-]/g, '');
  const dir = path.join(CHUNKS_DIR, safeId);
  if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
  return dir;
}

function saveChunk(uploadId, chunkIndex, buffer) {
  const dir = ensureSessionDir(uploadId);
  const chunkPath = path.join(dir, `chunk_${String(chunkIndex).padStart(6, '0')}`);
  fs.writeFileSync(chunkPath, buffer);
  return { chunkPath, bytes: buffer.length };
}

async function assembleChunks(uploadId, totalChunks, extension = 'webm') {
  const dir = ensureSessionDir(uploadId);
  const safeExt = extension.replace(/[^a-z0-9]/gi, '').toLowerCase() || 'webm';
  const filename = `${uploadId}.${safeExt}`;
  const outPath = path.join(VIDEOS_DIR, filename);

  const hash = crypto.createHash('sha256');
  const writeStream = fs.createWriteStream(outPath);
  let totalBytes = 0;

  for (let i = 0; i < totalChunks; i++) {
    const chunkPath = path.join(dir, `chunk_${String(i).padStart(6, '0')}`);
    if (!fs.existsSync(chunkPath)) {
      writeStream.destroy();
      throw new Error(`Missing chunk index ${i}`);
    }
    const buf = fs.readFileSync(chunkPath);
    hash.update(buf);
    totalBytes += buf.length;
    writeStream.write(buf);
  }

  await new Promise((resolve, reject) => {
    writeStream.on('finish', resolve);
    writeStream.on('error', reject);
    writeStream.end();
  });

  // Clean up chunks
  fs.rmSync(dir, { recursive: true, force: true });

  return {
    driver: STORAGE_DRIVER,
    filename,
    sizeBytes: totalBytes,
    sha256: hash.digest('hex')
  };
}

function deleteVideo(filename) {
  if (!filename) return false;
  const safeName = path.basename(filename);
  const fullPath = path.join(VIDEOS_DIR, safeName);
  if (fs.existsSync(fullPath)) {
    fs.unlinkSync(fullPath);
    return true;
  }
  return false;
}

function getVideoPath(filename) {
  if (!filename) return null;
  const safeName = path.basename(filename);
  const fullPath = path.join(VIDEOS_DIR, safeName);
  return fs.existsSync(fullPath) ? fullPath : null;
}

function streamVideo(req, res, filename, mimeType = 'video/webm') {
  const filePath = getVideoPath(filename);
  if (!filePath) {
    res.status(404).json({ error: 'Video file not found on disk' });
    return;
  }

  const stat = fs.statSync(filePath);
  const fileSize = stat.size;
  const range = req.headers.range;

  if (range) {
    const parts = range.replace(/bytes=/, '').split('-');
    const start = parseInt(parts[0], 10);
    const end = parts[1] ? parseInt(parts[1], 10) : fileSize - 1;
    if (start >= fileSize || end >= fileSize) {
      res.status(416).set('Content-Range', `bytes */${fileSize}`).end();
      return;
    }
    const chunkSize = end - start + 1;
    res.writeHead(206, {
      'Content-Range': `bytes ${start}-${end}/${fileSize}`,
      'Accept-Ranges': 'bytes',
      'Content-Length': chunkSize,
      'Content-Type': mimeType
    });
    fs.createReadStream(filePath, { start, end }).pipe(res);
  } else {
    res.writeHead(200, {
      'Content-Length': fileSize,
      'Content-Type': mimeType,
      'Accept-Ranges': 'bytes'
    });
    fs.createReadStream(filePath).pipe(res);
  }
}

module.exports = {
  saveChunk,
  assembleChunks,
  deleteVideo,
  getVideoPath,
  streamVideo
};
