#!/bin/sh
# Primeira instalação da loja na VPS. Rodar UMA vez, na raiz do site, LOGO DEPOIS do git pull
# (o menu já aponta para /mudas/ e /unieco/; até rodar isto, esses endereços dão 404):
#     sudo sh _gerador/preparar-loja.sh [usuario-do-php] [caminho-do-php] [grupo]
# Padrões: usuário www-data, PHP /usr/bin/php, grupo = o do usuário.
# Cria as pastas que o PHP precisa gravar e roda os dois geradores. A raiz do site continua
# sem escrita para o PHP (de propósito). Não apaga nada.
# O usuário (ou o grupo) precisa ser o mesmo que o Sistema Ecotec usa ao gravar loja/_dados/
# e as fotos; se o sistema roda com outro usuário, passe o grupo comum como 3º argumento.
set -eu

USUARIO="${1:-www-data}"
PHP="${2:-/usr/bin/php}"
GRUPO="${3:-$USUARIO}"
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"

if [ "$(id -u)" -ne 0 ]; then
  echo "Rode com sudo: sudo sh _gerador/preparar-loja.sh [usuario-do-php] [caminho-do-php] [grupo]" >&2
  exit 1
fi
if ! id "$USUARIO" >/dev/null 2>&1; then
  echo "Usuário '$USUARIO' não existe. Informe o usuário do PHP/Apache." >&2
  exit 1
fi
if ! getent group "$GRUPO" >/dev/null 2>&1; then
  echo "Grupo '$GRUPO' não existe." >&2
  exit 1
fi
if [ ! -x "$PHP" ]; then
  echo "PHP de linha de comando não encontrado em $PHP. Passe o caminho como 2º argumento." >&2
  exit 1
fi

cd "$RAIZ"
for d in mudas unieco loja loja/_dados assets/images/loja; do
  install -d -o "$USUARIO" -g "$GRUPO" -m 2775 "$d"
  echo "pasta pronta: $d"
done
# O sitemap.xml já existe por causa do blog; se faltar, cria vazio com o dono certo.
[ -f sitemap.xml ] || install -o "$USUARIO" -g "$GRUPO" -m 664 /dev/null sitemap.xml

sudo -u "$USUARIO" "$PHP" _gerador/gerar-blog.php
sudo -u "$USUARIO" "$PHP" _gerador/gerar-loja.php
echo "Pronto. Falta só bloquear /loja/ e /_gerador no Nginx (ver LOJA-INTEGRACAO.md)."
