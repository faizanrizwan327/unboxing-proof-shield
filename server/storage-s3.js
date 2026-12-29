/**
 * Production AWS S3 / Cloudflare R2 Storage Adapter.
 * To activate:
 *   1. npm install @aws-sdk/client-s3 @aws-sdk/s3-request-presigner
 *   2. Set STORAGE_DRIVER=s3 and S3_* env vars in .env
 */
const fs = require('fs');

function isS3Configured() {
  return Boolean(
    process.env.STORAGE_DRIVER === 's3' &&
    process.env.S3_BUCKET &&
    process.env.S3_ACCESS_KEY_ID &&
    process.env.S3_SECRET_ACCESS_KEY
  );
}

async function getS3Client() {
  const { S3Client } = require('@aws-sdk/client-s3');
  return new S3Client({
    region: process.env.S3_REGION || 'auto',
    endpoint: process.env.S3_ENDPOINT || undefined,
    forcePathStyle: true,
    // Prevent AWS SDK v3.729+ default flexible checksums from breaking Cloudflare R2 PUT/GET requests.
    requestChecksumCalculation: 'WHEN_REQUIRED',
    responseChecksumValidation: 'WHEN_REQUIRED',
    credentials: {
      accessKeyId: process.env.S3_ACCESS_KEY_ID,
      secretAccessKey: process.env.S3_SECRET_ACCESS_KEY
    }
  });
}

async function uploadFileToS3(localFilePath, key, contentType = 'video/webm') {
  const { PutObjectCommand } = require('@aws-sdk/client-s3');
  const client = await getS3Client();
  const body = fs.createReadStream(localFilePath);
  await client.send(new PutObjectCommand({
    Bucket: process.env.S3_BUCKET,
    Key: key,
    Body: body,
    ContentType: contentType
  }));
  return { bucket: process.env.S3_BUCKET, key };
}

async function deleteFileFromS3(key) {
  const { DeleteObjectCommand } = require('@aws-sdk/client-s3');
  const client = await getS3Client();
  await client.send(new DeleteObjectCommand({
    Bucket: process.env.S3_BUCKET,
    Key: key
  }));
  return true;
}

async function getSignedVideoUrl(key, expiresInSec = 3600) {
  const { GetObjectCommand } = require('@aws-sdk/client-s3');
  const { getSignedUrl } = require('@aws-sdk/s3-request-presigner');
  const client = await getS3Client();
  const cmd = new GetObjectCommand({
    Bucket: process.env.S3_BUCKET,
    Key: key
  });
  return getSignedUrl(client, cmd, { expiresIn: expiresInSec });
}

module.exports = {
  isS3Configured,
  uploadFileToS3,
  deleteFileFromS3,
  getSignedVideoUrl
};
