# SIGA-CEAN Web

Controle de estoque do **CEAN – Centro de Apoio aos Animais** (Cruzeiro-SP), em versão web.
Projeto acadêmico do curso de Análise e Desenvolvimento de Sistemas (FATEC).

É a versão em **PHP (Laravel) + PostgreSQL** do protótipo desktop feito em C#
([ACELERA](https://github.com/leomc06/ACELERA)). Agora os dados ficam gravados no banco.

## Funcionalidades

- Login com dois perfis: o **Veterinário** consulta e registra saídas; o resto é do **Administrativo**
- Painel com os alertas (sem estoque, crítico, abaixo do mínimo, validade próxima, vencidos)
- Estoque com busca sem acentos, filtros por categoria e situação, e ficha do produto
- Cadastro e edição de produtos, com aviso de nome parecido
- Entrada, saída (primeiro o que vence antes) e ajuste de balanço, sempre com conferência antes de gravar
- Histórico com filtros; correção e cancelamento com motivo
- Relatório de consumo e por categoria (com PDF) e gráficos

## Como rodar

Precisa apenas do **Docker** (no Windows, use o Docker Desktop e rode os comandos dentro do WSL 2) e do Git.

```bash
git clone https://github.com/leomc06/acelera-web.git
cd acelera-web
cp .env.example .env

# baixa as dependências PHP (só na primeira vez)
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 composer install --ignore-platform-reqs

./vendor/bin/sail up -d --build --wait   # o primeiro build demora alguns minutos
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

Abra <http://localhost:8088>.

Se `id -u` não for 1000, ajuste `WWWUSER` e `WWWGROUP` no `.env` antes do `sail up`.
As portas (8088 do site, 5440 do banco) também estão no `.env`.

### Login de teste

| Usuário | Senha      | Perfil         |
|---------|------------|----------------|
| `admin` | `admin123` | Administrativo |
| `vet`   | `vet123`   | Veterinário    |

São usuários fictícios, só para demonstração.

### Dia a dia

```bash
./vendor/bin/sail up -d       # ligar
./vendor/bin/sail down        # desligar (os dados continuam)
./vendor/bin/sail test        # testes automatizados
./vendor/bin/sail artisan migrate:fresh --seed   # APAGA TUDO e volta aos dados iniciais
```

## Dados de exemplo

Os 134 produtos, as quantidades e o histórico vêm da planilha real do CEAN (`database/dados/`).
A planilha não informa estoque mínimo nem validade, então esses alertas só aparecem depois de cadastrados.

## Onde está cada coisa

| Pasta | Conteúdo |
|---|---|
| `app/Models`, `app/Enums` | Produto (regra de saída por validade), movimentações e tipos |
| `app/Services` | Regras de estoque e relatórios |
| `app/Livewire`, `app/Http/Controllers` | Telas |
| `resources/views` | HTML das telas e dos PDFs |
| `database/migrations`, `database/seeders` | Tabelas e dados iniciais |
| `tests/` | Testes das regras, permissões e telas |

## Antes de publicar na internet

Este projeto está configurado para uso **local**. Para publicar: troque as senhas (inclusive a do banco),
use `APP_ENV=production` e `APP_DEBUG=false`, e sirva por HTTPS com um servidor web de produção.

## Próximos passos

Leitura de códigos de barras/QR com ESP32: o leitor enviará o código ao sistema e o usuário confirma na tela.
