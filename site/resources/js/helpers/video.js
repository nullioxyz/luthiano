/** Foto do momento em que o vídeo está, em JPEG. Devolve null quando o navegador não consegue. */
export const captureFrame = (video, name = 'capa.jpg') => new Promise((resolve) => {
  const { videoWidth: width, videoHeight: height } = video;
  if (!width || !height) {
    resolve(null);
    return;
  }

  const scale = Math.min(1, 1080 / width);
  const canvas = document.createElement('canvas');
  canvas.width = Math.round(width * scale);
  canvas.height = Math.round(height * scale);

  try {
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.toBlob((blob) => resolve(blob && new File([blob], name, { type: 'image/jpeg' })), 'image/jpeg', 0.86);
  } catch {
    resolve(null);
  }
});
