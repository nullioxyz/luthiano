import { useCallback, useEffect, useRef, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import CookieConsent from '@/Components/Site/CookieConsent';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { fileUrl } from '@/helpers/images';
import { visit } from '@/helpers/videoList';
import useBatches from '@/hooks/useBatches';
import { messages, videos as texts } from '@theme/theme';

const calm = () => window.matchMedia('(prefers-reduced-motion:reduce)').matches;

function Reel({ video, site, active, muted, onBlocked }) {
  const player = useRef(null);
  const [paused, setPaused] = useState(true);
  const [open, setOpen] = useState(false);

  const play = useCallback(() => {
    player.current?.play().catch((error) => {
      // Sem um toque antes, o navegador só deixa tocar sem som.
      if (error.name === 'NotAllowedError' && !player.current?.muted) onBlocked();
    });
  }, [onBlocked]);

  useEffect(() => {
    const element = player.current;
    if (!active) {
      element.pause();
      if (element.currentTime) element.currentTime = 0;
      setOpen(false);
    } else if (!calm()) {
      play();
    }
  }, [active, muted, play]);

  const toggle = () => (player.current.paused ? play() : player.current.pause());

  return (
    <>
      <video
        ref={player}
        src={fileUrl(video.file.uuid)}
        poster={video.cover ? fileUrl(video.cover.uuid, { size: 'md' }) : undefined}
        preload={active ? 'auto' : 'metadata'}
        muted={muted}
        loop
        playsInline
        onPlay={() => setPaused(false)}
        onPause={() => setPaused(true)}
      />
      <button type="button" className="reel__toque" onClick={toggle} aria-label={paused ? texts.play : texts.pause}>
        {active && paused && <span className="video__icone"><Icon name="play" size={26} /></span>}
      </button>
      <div className={`reel__texto ${open ? 'aberto' : ''}`}>
        <h1>{video.title}</h1>
        {video.description && (
          <button type="button" aria-expanded={open} onClick={() => setOpen(!open)}>{video.description}</button>
        )}
      </div>
      <WhatsappLink className="reel__zap" number={site.whatsapp} message={messages.video(video)} aria-label={texts.button} title={texts.button}>
        <Icon name="whatsapp" size={24} />
      </WhatsappLink>
    </>
  );
}

/**
 * Vídeos em tela cheia, um por vez, rolando para os dois lados. Todos têm lugar na lista desde o
 * começo, vazio; os dados chegam quando a pessoa se aproxima, e a rolagem nunca salta.
 */
export default function VideoPlayer({ site, ids, videos: initial }) {
  const { loaded, load, failed } = useBatches(ids, initial, 'site.videos.batch');
  // O endereço acompanha a rolagem, então vale mais que o vídeo com que a página abriu.
  const { url } = usePage();
  const [index, setIndex] = useState(() => {
    const slug = url.split(/[?#]/)[0].split('/').pop();
    return Math.max(0, ids.indexOf(Object.values(loaded).find((video) => video?.slug === slug)?.id));
  });
  const [muted, setMuted] = useState(false);
  const list = useRef(null);
  const start = useRef(index);
  const mute = useCallback(() => setMuted(true), []);

  const go = useCallback((next) => {
    list.current?.children[next]?.scrollIntoView({ behavior: calm() ? 'auto' : 'smooth' });
  }, []);

  useEffect(() => {
    const root = list.current;
    root.scrollTop = start.current * root.clientHeight;

    const observer = new IntersectionObserver((entries) => {
      const visible = entries.find((entry) => entry.isIntersecting);
      if (visible) setIndex([...root.children].indexOf(visible.target));
    }, { root, threshold: 0.6 });

    [...root.children].forEach((reel) => observer.observe(reel));
    return () => observer.disconnect();
  }, []);

  useEffect(() => {
    load(index - 3, index + 5);
  }, [index, load]);

  const current = loaded[ids[index]];

  useEffect(() => {
    if (!current) return;
    const address = route('site.video', current.slug, false);
    if (window.location.pathname !== address) {
      const { state } = window.history;
      // Com o vídeo nas props, voltar para cá pelo navegador abre no lugar certo.
      window.history.replaceState({ ...state, url: address, props: { ...state.props, videos: [current] } }, '', address);
    }
  }, [current]);

  useEffect(() => {
    const onKey = (event) => {
      const step = { ArrowDown: 1, PageDown: 1, ArrowUp: -1, PageUp: -1 }[event.key];
      if (!step) return;
      event.preventDefault();
      go(index + step);
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [go, index]);

  const back = () => {
    if (!visit.fromGrid) return true;
    window.history.back();
    return false;
  };

  return (
    <>
      <Head title={current?.title ?? texts.title} />
      <main className="reels">
        <div className="reels__lista" ref={list}>
          {ids.map((id, position) => {
            const near = Math.abs(position - index) <= 1;
            const video = loaded[id];

            return (
              <article key={id} className="reel" aria-label={video?.title} inert={position === index ? undefined : ''}>
                {near && video && <Reel video={video} site={site} active={position === index} muted={muted} onBlocked={mute} />}
                {position === index && !video && (failed || video === null) && (
                  <button type="button" className="btn btn--linha" onClick={() => (failed ? load(index, index + 5) : go(index + 1))}>
                    {failed ? texts.retry : texts.next}
                  </button>
                )}
              </article>
            );
          })}
        </div>
        <Link className="seta reels__voltar" href={route('site.videos')} onBefore={back} aria-label={texts.back}><Icon name="left" /></Link>
        <button type="button" className="seta reels__som" onClick={() => setMuted(!muted)} aria-label={muted ? texts.soundOn : texts.soundOff}>
          <Icon name={muted ? 'muted' : 'sound'} />
        </button>
        <div className="reels__passos">
          <button type="button" className="seta" disabled={index === 0} onClick={() => go(index - 1)} aria-label={texts.previous}><Icon name="up" /></button>
          <button type="button" className="seta" disabled={index === ids.length - 1} onClick={() => go(index + 1)} aria-label={texts.next}><Icon name="down" /></button>
        </div>
      </main>
      <CookieConsent />
    </>
  );
}
