/*
 * Reduz o vídeo no próprio aparelho, antes do envio, para o servidor não precisar converter nada.
 * Também transforma o HEVC do iPhone em H.264, que abre em qualquer celular.
 */
const SHORT_SIDE = 720;
const BITRATE = 2_500_000;
// Abaixo disso o ganho não paga a espera nem a perda de qualidade.
const LIGHT_BITRATE = 3_500_000;

/** Tamanho final, com o lado menor em até 720. */
export const targetSize = (width, height) => {
  const scale = Math.min(1, SHORT_SIDE / Math.min(width, height));
  const even = (value) => Math.round((value * scale) / 2) * 2;
  return { width: even(width), height: even(height) };
};

export const isLight = ({ codec, width, height, bytes, seconds }) =>
  codec === 'avc' && Math.min(width, height) <= SHORT_SIDE && (bytes * 8) / seconds <= LIGHT_BITRATE;

/** Devolve o arquivo reduzido, ou o original quando já é leve ou o navegador não consegue converter. */
export async function compressVideo(file, { onProgress, signal } = {}) {
  if (typeof VideoEncoder === 'undefined') return file;

  // Biblioteca grande: só é baixada por quem envia vídeo.
  const { ALL_FORMATS, BlobSource, BufferTarget, Conversion, Input, Mp4OutputFormat, Output, Quality } = await import('mediabunny');
  const input = new Input({ source: new BlobSource(file), formats: ALL_FORMATS });

  try {
    const track = await input.getPrimaryVideoTrack();
    if (!track) return file;

    const [codec, width, height, seconds, audio] = await Promise.all([
      track.getCodec(), track.getDisplayWidth(), track.getDisplayHeight(), input.computeDuration(), input.getPrimaryAudioTrack(),
    ]);
    if (isLight({ codec, width, height, bytes: file.size, seconds })) return file;

    const target = new BufferTarget();
    const conversion = await Conversion.init({
      input,
      output: new Output({ format: new Mp4OutputFormat({ fastStart: 'in-memory' }), target }),
      video: {
        ...targetSize(width, height), fit: 'contain', codec: 'avc', quality: new Quality({ bitrate: BITRATE, bitrateMode: 'variable' }), forceTranscode: true, allowTransformationMetadata: false,
      },
      // O som em AAC é copiado como está.
      audio: { codec: 'aac' },
    });

    const kept = (type) => conversion.utilizedTracks.some((item) => item.type === type);
    if (!conversion.isValid || !kept('video') || (audio && !kept('audio'))) return file;

    conversion.onProgress = (progress) => onProgress?.(Math.round(progress * 100));
    signal?.addEventListener('abort', () => conversion.cancel(), { once: true });
    if (signal?.aborted) return file;
    await conversion.execute();

    const smaller = target.buffer.byteLength < file.size;
    if (codec === 'avc' && !smaller) return file;
    return new File([target.buffer], 'video.mp4', { type: 'video/mp4' });
  } catch {
    return file;
  } finally {
    input.dispose?.();
  }
}
