import { Head, Link } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import Title from '@theme/Components/Title';
import { fileUrl, photoAttrs } from '@/helpers/images';
import Layout from '@theme/Layout';
import { videos as texts } from '@theme/theme';

/** Grade de capas em pé. Tocar em uma abre o modo de sequência (VideoPlayer). */
export default function Videos({ site, navigation, videos, meta_title: title }) {
  return (
    <Layout site={site} navigation={navigation}>
      <Head title={title} />
      <div className="pagina faixa">
        <header className="cabecalho">
          <Title as="h1" text={texts.title} />
          <p>{videos.length ? texts.text : texts.empty}</p>
        </header>
        <ul className="videos">
          {videos.map((video, index) => (
            <li key={video.id}>
              <Link className="video" href={route('site.video', video.slug)}>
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
      </div>
    </Layout>
  );
}
