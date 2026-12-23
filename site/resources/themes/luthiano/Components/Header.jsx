import { useEffect, useRef, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { catalogUrl } from '@/helpers/catalog';
import { brand, catalog } from '@theme/theme';

/** No celular as categorias e páginas ficam num painel; o WhatsApp está sempre visível. */
export default function Header({ site, navigation, active, message, tracking }) {
  const { url, props: { pages = [] } } = usePage();
  const [open, setOpen] = useState(false);
  const button = useRef(null);
  const total = navigation.reduce((sum, { count }) => sum + count, 0);

  useEffect(() => {
    if (!open) return undefined;

    const onKey = (event) => {
      if (event.key !== 'Escape') return;
      setOpen(false);
      button.current?.focus();
    };
    const wide = window.matchMedia('(min-width:1024px)');
    const close = () => setOpen(false);

    document.addEventListener('keydown', onKey);
    wide.addEventListener('change', close);
    return () => {
      document.removeEventListener('keydown', onKey);
      wide.removeEventListener('change', close);
    };
  }, [open]);

  return (
    <>
      <header className="cabeca">
        <div className="cabeca__in">
          <Link className="marca" href={route('home.index')} aria-label={`${brand.name}, página inicial`}>
            <img {...brand.logo} alt={brand.name} />
          </Link>

          <button
            ref={button}
            className="menu-btn"
            type="button"
            aria-expanded={open}
            aria-controls="menu-principal"
            onClick={() => setOpen(!open)}
          >
            <Icon name="menu" />
            <span>Menu</span>
            <Icon name="down" size={11} className="chev" />
          </button>

          <nav className={`menu ${open ? 'aberto' : ''}`} id="menu-principal" aria-label={`Menu do site e categorias do ${catalog.name}`}>
            <ul className="abas">
              {[{ slug: '', title: 'Todos', count: total }, ...navigation].map(({ slug, title, count }) => (
                <li key={slug}>
                  <Link
                    className="aba"
                    href={catalogUrl(slug)}
                    aria-current={active === slug ? 'page' : undefined}
                    onClick={() => setOpen(false)}
                  >
                    <span>{title}</span><span className="n">{count}</span>
                  </Link>
                </li>
              ))}
              {pages.map(({ key, title, url: address }) => (
                <li key={key} className="aba__pagina">
                  <Link
                    className="aba"
                    href={address}
                    aria-current={url.split(/[?#]/)[0] === address ? 'page' : undefined}
                    onClick={() => setOpen(false)}
                  >
                    {title}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>

          <WhatsappLink className="zap" number={site.whatsapp} message={message} tracking={tracking} aria-label="Falar no WhatsApp">
            <Icon name="chat" /><span>WhatsApp</span>
          </WhatsappLink>
        </div>
      </header>
      <div className={`menu-fundo ${open ? 'aberto' : ''}`} onClick={() => setOpen(false)} />
    </>
  );
}
