const line = { stroke: 'currentColor', strokeWidth: 1.4, strokeLinecap: 'round', strokeLinejoin: 'round' };

const icons = {
  menu: <path d="M2.4 4.4h11.2M2.4 8h11.2M2.4 11.6h11.2" {...line} />,
  down: <path d="M3.4 6 8 10.6 12.6 6" {...line} />,
  up: <path d="M3.4 10 8 5.4l4.6 4.6" {...line} />,
  sound: <path d="M2.4 6.2v3.6h2.4L8.2 12.6V3.4L4.8 6.2H2.4ZM10.6 5.8a3.2 3.2 0 0 1 0 4.4M12.4 4a5.7 5.7 0 0 1 0 8" {...line} />,
  muted: <path d="M2.4 6.2v3.6h2.4L8.2 12.6V3.4L4.8 6.2H2.4ZM10.8 6.4l3.2 3.2M14 6.4l-3.2 3.2" {...line} />,
  left: <path d="M9.8 3.4 5.2 8l4.6 4.6" {...line} />,
  right: <path d="M6.2 3.4 10.8 8l-4.6 4.6" {...line} />,
  pause: <path d="M5.6 3.4v9.2M10.4 3.4v9.2" {...line} />,
  play: <path d="M5 3.2 12 8l-7 4.8V3.2Z" {...line} />,
  chat: <path d="M14 7.6c0 3-2.7 5.4-6 5.4-.9 0-1.8-.2-2.6-.5L2 13.5l1.1-3.2C2.4 9.5 2 8.6 2 7.6 2 4.6 4.7 2.2 8 2.2s6 2.4 6 5.4Z" {...line} />,
  shield: <><path d="M8 1.8 13.2 4v4c0 3-2.2 5.1-5.2 6.2C5 13.1 2.8 11 2.8 8V4L8 1.8Z" {...line} /><path d="m5.9 7.9 1.5 1.5 3-3.1" {...line} /></>,
  check: <path d="M2.4 8.4 6 12l7.6-8" {...line} />,
  card: <><rect x="1.8" y="3.4" width="12.4" height="9.2" rx="1.6" {...line} /><path d="M1.8 6.6h12.4" {...line} /></>,
  diamond: <path d="M8 1.9 14.1 8 8 14.1 1.9 8 8 1.9Z" {...line} />,
  plug: <><path d="M8 2.4v6.2" {...line} /><path d="M4.5 5.2a4.4 4.4 0 1 0 7 0" {...line} /></>,
  info: <><circle cx="8" cy="8" r="6.2" {...line} /><path d="M8 4.8v3.6M8 11v.1" {...line} /></>,
};

export default function Icon({ name, size = 16, className }) {
  return (
    <svg className={className} width={size} height={size} viewBox="0 0 16 16" fill="none" aria-hidden="true">
      {icons[name]}
    </svg>
  );
}
