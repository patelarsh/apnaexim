import { Camera, CameraResultType, CameraSource } from '@capacitor/camera';
import { Capacitor } from '@capacitor/core';
import { Directory, Filesystem } from '@capacitor/filesystem';
import { Share } from '@capacitor/share';

/**
 * True when running inside the packaged Android (or iOS) Capacitor shell.
 */
export function isNativeApp(): boolean {
  return Capacitor.isNativePlatform();
}

/**
 * Opens the native Android share sheet on mobile, falling back to Web Share API
 * or clipboard copy in desktop browsers.
 */
export async function shareDocumentLink(opts: {
  title: string;
  text?: string;
  url: string;
}): Promise<'shared' | 'copied' | 'unsupported'> {
  if (isNativeApp()) {
    await Share.share({
      title: opts.title,
      text: opts.text,
      url: opts.url,
      dialogTitle: opts.title,
    });
    return 'shared';
  }

  if (typeof navigator !== 'undefined' && typeof navigator.share === 'function') {
    await navigator.share({ title: opts.title, text: opts.text, url: opts.url });
    return 'shared';
  }

  if (typeof navigator !== 'undefined' && navigator.clipboard) {
    await navigator.clipboard.writeText(opts.url);
    return 'copied';
  }

  return 'unsupported';
}

function blobToBase64(blob: Blob): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onloadend = () => {
      const result = typeof reader.result === 'string' ? reader.result : '';
      const commaIdx = result.indexOf(',');
      resolve(commaIdx >= 0 ? result.slice(commaIdx + 1) : result);
    };
    reader.onerror = () => reject(reader.error ?? new Error('Failed to read file.'));
    reader.readAsDataURL(blob);
  });
}

/**
 * Downloads a PDF to the device and opens the native share sheet on Android,
 * or triggers a standard browser download on web.
 */
export async function saveAndSharePdf(blob: Blob, filename: string): Promise<void> {
  const safeName = filename.endsWith('.pdf') ? filename : `${filename}.pdf`;

  if (isNativeApp()) {
    const data = await blobToBase64(blob);
    const saved = await Filesystem.writeFile({
      path: safeName,
      data,
      directory: Directory.Cache,
    });
    await Share.share({
      title: safeName,
      url: saved.uri,
      dialogTitle: `Share ${safeName}`,
    });
    return;
  }

  const objectUrl = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = objectUrl;
  link.download = safeName;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
}

/**
 * Launches the native camera / photo picker on Android to capture container seals,
 * supplier challans, or lab COA photos. Returns a data URL or null if cancelled.
 */
export async function captureEvidencePhoto(): Promise<string | null> {
  if (!isNativeApp()) {
    return null;
  }

  const photo = await Camera.getPhoto({
    quality: 80,
    allowEditing: false,
    resultType: CameraResultType.DataUrl,
    source: CameraSource.Prompt,
  });

  return photo.dataUrl ?? null;
}
