/** Fim de uma lista de useInfiniteList: marca onde pedir mais e, se a internet falhar, deixa tentar de novo. */
export default function ListEnd({ list, label }) {
  if (!list.more) return null;

  return (
    <div className="lista__fim" ref={list.end}>
      {list.failed && <button type="button" className="btn btn--linha" onClick={list.retry}>{label}</button>}
    </div>
  );
}
