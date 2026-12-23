# Facebook: Pixel e API de Conversões

Com a permissão de anúncios aceita no aviso de cookies, cada evento sai duas vezes: do navegador (Pixel) e do servidor (API de Conversões). Os dois levam o mesmo nome e o mesmo ID, e o Facebook descarta a repetição.

| Evento | Quando |
| --- | --- |
| `PageView` | Toda página pública aberta |
| `ViewContent` | Página de uma peça |
| `Lead` | Clique em um botão do WhatsApp (`WhatsappLink`) |

## Caminho no código

`resources/js/tracking/meta.js` → `POST /meta/events` → `MetaTrackingController` → fila → `SendMetaConversionJob`. O resultado fica em `meta_conversion_deliveries`, sem dados pessoais, e aparece em Eventos do Facebook (só para o super admin).

## Ligar

```dotenv
FACEBOOK_PIXEL_ID=
FACEBOOK_PIXEL_ENABLED=true
FACEBOOK_CAPI_ENABLED=true
FACEBOOK_CAPI_ACCESS_TOKEN=
FACEBOOK_GRAPH_API_VERSION=v25.0
```

Confira a versão atual da Graph API na documentação da Meta. O envio depende da fila (`queue:work`). `TRUSTED_PROXIES` só deve ser preenchido se o site estiver atrás de um proxy conhecido.

## Conferir no computador

1. Preencha as variáveis e `FACEBOOK_TEST_EVENT_CODE`, e use `ANALYTICS_ENABLE_LOCAL=true`.
2. `APP_URL` precisa ser o endereço exato aberto no navegador: outros endereços são recusados.
3. Abra Gerenciador de Eventos > Eventos de teste.
4. Recuse os cookies e confirme que nada chega.
5. Aceite só os de anúncios, abra uma peça e clique no WhatsApp. Navegador e servidor devem aparecer com o mesmo ID.
6. Apague `FACEBOOK_TEST_EVENT_CODE` antes de publicar.

Documentação: https://developers.facebook.com/documentation/ads-commerce/conversions-api
