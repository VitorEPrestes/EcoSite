#!/bin/sh
# Lançamento da loja: tira o selo "Em breve" do menu e do rodapé de todas as páginas fixas e dos
# modelos, e liga a chave loja.menu_em_breve = false no config.php. Rodar no seu computador, na raiz
# do site, e depois commitar e fazer o deploy:   sh _gerador/lancar-loja.sh
set -eu
cd "$(dirname "$0")/.."
SELO=' <span class="nav-breve">Em breve</span>'
n=0
for f in $(grep -rlF --include=*.html "$SELO" . | grep -v '^./blog/' ); do
  # troca literal, sem expressão regular
  awk -v s="$SELO" '{ while ((i = index($0, s)) > 0) $0 = substr($0, 1, i-1) substr($0, i + length(s)); print }' "$f" > "$f.tmp" && mv "$f.tmp" "$f"
  n=$((n+1))
done
sed -i "s/'menu_em_breve' => true/'menu_em_breve' => false/" _gerador/config.php
echo "selo removido de $n arquivo(s). Falta: rodar os geradores (preparar/gerar-blog/gerar-loja), commitar e publicar."
