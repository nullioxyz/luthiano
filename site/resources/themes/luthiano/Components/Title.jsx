/** Título com as últimas palavras em itálico, como no catálogo impresso. */
export default function Title({ as: Tag = 'h2', text, tail = 1, className, children }) {
  const words = text.trim().split(/\s+/);
  const start = words.slice(0, -tail).join(' ');

  return (
    <Tag className={className}>
      {start} <span className="it">{words.slice(-tail).join(' ')}</span>{children}
    </Tag>
  );
}
