import { useEffect, useRef } from 'react';
import { Head, Link } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import Title from '@theme/Components/Title';
import { fileUrl, photoAttrs } from '@/helpers/images';
import { BATCH, visit } from '@/helpers/videoList';
import useVideos from '@/hooks/useVideos';
import Layout from '@theme/Layout';
import { videos as texts } from '@theme/theme';

/** Grade de capas em pé, que cresce com a rolagem. Tocar em uma abre a sequência (VideoPlayer). */
export default function Videos({ site, navigation, ids, videos: initial, meta_title: title }) {
  const { loaded, load, failed } = useVideos(ids, initial, 'videos');
  const end = useRef(null);
  const shown = ids.findIndex((id) => !(id in loaded));
  const count = shown === -1 ? ids.length : shown;
  const videos = ids.slice(0, count).map((id) => loaded[id]).filter(Boolean);
  const more = count < ids.length;

  useEffect(() => {
    visit.fromGrid = false;
  }, []);

  useEffect(() => {
    if (!more || failed) return undefined;
    // Pede os próximos antes de a pessoa chegar ao fim.
    const observer = new IntersectionObserver(([entry]) => entry.isIntersecting && load(count, count + BATCH), { rootMargin: '900px' });
    observer.observe(end.current);
    return () => observer.disconnect();
  }, [count, failed, load, more]);

  return (
    <Layout site={site} navigation={navigation}>
      <Head title={title} />
      <div className="pagina faixa">
        <header className="cabecalho">
          <Title as="h1" text={texts.title} />
          <p>{ids.length ? texts.text : texts.empty}</p>
        </header>
        <ul className="videos">
          {videos.map((video, index) => (
            <li key={video.id}>
              <Link className="video" href={route('site.video', video.slug)} onSuccess={() => { visit.fromGrid = true; }}>
                {video.cover ? (
                  <img {...photoAttrs(video.cover, '(min-width:1000px) 300px, (min-width:700px) 33vw, 50vw')} alt="" loading={index < 4 ? 'eager' : 'lazy'} />
                ) : (
                  <video src={`${fileUrl(video.file.uuid)}#t=0.5`} preload="metadata" muted playsInline tabIndex={-1} />
                )}
                <span className="video__icone"><Icon name="play" size={18} /></span>
                <span className="video__titulo">{video.title}</span>
              </Link>
            </li>
          ))}
        </ul>
        {more && (
          <div className="videos__fim" ref={end}>
            {failed && <button type="button" className="btn btn--linha" onClick={() => load(count, count + BATCH)}>{texts.retry}</button>}
          </div>
        )}
      </div>
    </Layout>
  );
}
