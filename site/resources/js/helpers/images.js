export const fileUrl = (uuid, { size, format, conversion } = {}) => {
  const params = new URLSearchParams();
  if (conversion) params.set('conversion', conversion); // ex: lg-webp
  if (size) params.set('size', size); // thumb | xs | sm | md | lg
  if (format) params.set('format', format); // webp | avif | jpg
  const qs = params.toString();
  const base = route('file.index', { uuid });
  return qs ? `${base}?${qs}` : base;
};

// Larguras das conversões da media-library (ver a trait HasPhotos).
const WIDTHS = { thumb: 200, xs: 480, sm: 768, md: 1280, lg: 1920 };

/** Atributos responsivos de uma foto. As fotos fixas já trazem `sources` (largura => URL). */
export const photoAttrs = (photo, sizes) => {
  const sources = photo.sources
    ? Object.entries(photo.sources)
    : Object.entries(WIDTHS).map(([size, width]) => [width, fileUrl(photo.uuid, { size, format: 'webp' })]);
  const [, src] = sources.find(([width]) => width >= 1280) ?? sources.at(-1);

  return {
    src,
    srcSet: sources.map(([width, url]) => `${url} ${width}w`).join(', '),
    sizes,
  };
};

/** Baixa a foto antes de ela aparecer, no mesmo tamanho que o navegador escolheria com esses `sizes`. */
export const preloadPhoto = (photo, sizes) => {
  const { src, srcSet } = photoAttrs(photo, sizes);
  // O `sizes` vem antes, para a escolha já ser a certa.
  Object.assign(new Image(), { sizes, srcset: srcSet, src });
};

/** A miniatura ampliada, que já está no navegador, ocupa o lugar enquanto a foto não chega. */
export const photoPlaceholder = (photo) => ({
  background: `url("${fileUrl(photo.uuid, { size: 'thumb', format: 'webp' })}") 50% 42% / cover no-repeat`,
});
