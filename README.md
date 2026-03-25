# Zoo S.D.C - Flutter + API PHP + MySQL

Sistema completo de gestão operacional para o Zoo S.D.C e CETRAS S.D.C.

## Estrutura

- `public_html/api/`: API REST em PHP puro (JWT, PDO, upload, PHPMailer)
- `flutter_app/`: aplicativo Flutter (Android/iOS)
- `sql/schema.sql`: schema completo do banco MySQL

## Backend (PHP)

### Requisitos

- PHP 8.1+
- MySQL 8+
- Composer

### Setup

1. Importe o banco:
   - Execute `sql/schema.sql` no MySQL.
2. Configure variáveis no servidor:
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - `JWT_SECRET`
   - `BASE_URL`
   - `EMAIL_NOTIF`
   - `EMAIL_APP_PASS`
   - `GOOGLE_CLIENT_ID` (opcional para validação forte Google)
   - `APPLE_CLIENT_ID` (opcional para validação forte Apple)
3. Instale dependências:
   - `cd public_html/api`
   - `composer install --no-dev --optimize-autoloader`
4. Garanta permissão de escrita para uploads:
   - `public_html/api/uploads/`
5. Configure rewrite (já incluído):
   - `public_html/api/.htaccess`

### Rotas implementadas

- `/auth` (login email, Google, Apple, register, ping)
- `/dashboard`
- `/animais`
- `/colaboradores`
- `/recintos`
- `/especies`
- `/conveniados`
- `/alimentos`
- `/procedimentos`
- `/manutencoes`
- `/agenda`
- `/alimentacao`
- `/interacao`
- `/dieta`
- `/enriquecimento`
- `/relatorios`

### Regras de negócio aplicadas

- Agenda bloqueia sábado/domingo/feriado (`feriados`).
- `GET /animais?microchip_suffix=XXXX` para validação de anamnese.
- `GET /animais?liberado_interacao=1` para interação.
- Cálculo de `proxima_alimentacao` para animais com alimentação `Espacada`.
- Upload validado (PDF/JPG/PNG, máximo 5MB) em `/uploads/{modulo}/{ano}/{mes}/`.
- Permissões por módulo no token JWT.

### Cron de notificação de vencimento

Arquivo:

- `public_html/api/cron/verificar_vencimentos.php`

Agende no cron do servidor (exemplo 08:00):

```bash
0 8 * * * php /caminho/para/public_html/api/cron/verificar_vencimentos.php
```

## App Flutter

### Requisitos

- Flutter 3.x
- Dart 3.x

### Setup

1. Instale dependências:

```bash
cd flutter_app
flutter pub get
```

2. Rode com URL da API:

```bash
flutter run --dart-define=API_BASE_URL=https://seudominio.com.br/api
```

### Arquitetura do app

- `Provider` para sessão/autenticação
- `Dio` com interceptor JWT
- `GoRouter` com proteção de rotas
- Telas `list + form` para todos os módulos
- Dashboard com 4 cards e navegação por permissão

### Funcionalidades implementadas

- Login por e-mail/senha, Google e Apple
- Controle de menu por permissões (`perm_cadastros`, `perm_manutencoes`, `perm_lancamentos`, `perm_relatorios`)
- Validação de microchip no formulário de procedimentos
- Dropdown de interação usando somente animais liberados

## Validação local executada

- PHP: `php -l` em todos os arquivos da API
- Flutter: `flutter analyze` sem issues

## Publicação sugerida

1. API: subir `public_html/api` no servidor compartilhado.
2. App: gerar builds:
   - Android: `flutter build apk --release --dart-define=API_BASE_URL=...`
   - iOS: `flutter build ipa --release --dart-define=API_BASE_URL=...`
