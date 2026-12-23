import PrimaryButton from '@/Components/PrimaryButton';

/** Id do formulário da tela; permite salvar por um botão que fica fora dele. */
export const FORM_ID = 'formulario';

/** Salvar no topo da tela, ao lado de Excluir e Voltar. */
export default function SaveButton() {
  return <PrimaryButton type="submit" form={FORM_ID}>Salvar</PrimaryButton>;
}
