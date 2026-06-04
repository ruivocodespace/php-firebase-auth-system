# 🔐 Sistema de Autenticação Híbrido (Firebase + PHP)

Este é um sistema completo e robusto de autenticação e gerenciamento de identidades. O projeto resolve um desafio clássico de engenharia de software: **sincronizar de forma segura um estado de autenticação assíncrono no cliente (Firebase Auth) com o controle de sessão tradicional no lado do servidor (PHP `$_SESSION`)**, garantindo uma excelente experiência de usuário (UX) sem abrir mão da segurança.

---

## 🚀 Funcionalidades Principais

- **Autenticação Multi-fator/Social:** Suporte a Login tradicional (E-mail/Senha) e Login Social expresso via **Google Sign-In**.
- **Segurança Server-Side (Anti-Bot):** Integração com o **Google reCAPTCHA v2**, cuja validação do token é feita estritamente no back-end para evitar fraudes ou desvios no cliente.
- **Verificação de E-mail:** Trava de segurança que impede que contas com e-mails não verificados acessem a área restrita (`dashboard.php`).
- **Ponte de Sessão Inteligente:** Sincronização assíncrona entre o Front-end e o Back-end via payloads JSON brutos (`php://input`), prevenindo condições de corrida (_Race Conditions_).

---

## 🛠️ Tecnologias Utilizadas

- **Front-end:** HTML5, CSS3, JavaScript (ES6)
- **Serviços/Banco de Dados:** Firebase Authentication & Firebase Firestore (NoSQL)
- **Back-end:** PHP 8.x
- **Segurança:** Google reCAPTCHA v2 API

---

## 🏗️ Arquitetura e Fluxo de Dados

O ecossistema foi dividido em camadas para garantir a separação de responsabilidades. O diagrama abaixo ilustra como o JavaScript atua como maestro, orquestrando as validações de segurança, a autenticação no Google e a abertura da sessão no servidor:

```mermaid
sequenceDiagram
    autonumber
    actor Usuario as Usuário
    participant Front as Front-end (JS/HTML)
    participant reCAPTCHA as Google reCAPTCHA
    participant Firebase as Firebase (Auth/Firestore)
    participant Backend as Back-end (PHP)

    %% Fase 1: Segurança e Validação
    Usuario->>Front: Tenta fazer Login / Cadastro
    Front->>Backend: Envia Token do reCAPTCHA (se aplicável)
    Backend->>reCAPTCHA: Valida Token Secret no servidor
    reCAPTCHA-->>Backend: Confirma se é humano (Score)
    Backend-->>Front: Libera continuação do fluxo

    %% Fase 2: Autenticação
    Front->>Firebase: Solicita Login (Google Sign-In ou Senha)
    Firebase-->>Front: Retorna Credenciais do Usuário (UID, E-mail)

    %% Fase 3: Registro de Novo Usuário no Banco
    Front->>Firebase: Consulta Firestore (É o 1º acesso?)

    alt Primeiro Acesso
        Front->>Firebase: Salva dados do perfil no Banco (Firestore)
    end

    %% Fase 4: Sincronização de Sessão (A Ponte)
    Front->>Backend: Envia sinal de sucesso (salvar_sessao.php)
    Backend->>Backend: Valida segurança e cria $_SESSION['logado'] = true
    Backend-->>Front: Responde: Sessão liberada
    Front->>Usuario: Redireciona para o Dashboard (Área Restrita)
```

---

## 📂 Estrutura de Arquivos

- `config.php`: Centraliza as configurações do ambiente e inicialização do sistema.
- `cadastro.php`: Tela de criação de conta com validação do reCAPTCHA e persistência inicial.
- `index.php`: Porta de entrada da aplicação (Login via E-mail ou Google e recuperação de senha).
- `verificacao.php`: Tela de transição que impede o acesso enquanto o e-mail não for verificado pelo link do Google.
- `verificar_captcha.php`: Script invisível em PHP que valida o token do reCAPTCHA diretamente contra a API do Google.
- `session.php`: **O coração da integração.** Recebe o payload do Firebase no back-end, popula a `$_SESSION` e manipula o ciclo de vida da sessão.
- `dashboard.php`: A área restrita do sistema, protegida estritamente por travas de sessão no servidor.

---

## 💡 Destaque Técnico: Evitando Condições de Corrida

Um dos maiores desafios de arquiteturas híbridas (JS + PHP) é garantir que o servidor termine de escrever a sessão antes que o navegador redirecione o usuário. Sem esse cuidado, o usuário pode cair no dashboard e ser rejeitado imediatamente.

No arquivo `session.php`, o problema foi corrigid0 utilizando a função `session_write_close()` logo após popular os dados do usuário:

```php
if (isset($data['uid']) && isset($data['email'])) {
    $_SESSION['logado'] = true;
    $_SESSION['uid'] = $data['uid'];
    $_SESSION['email'] = $data['email'];

    // Força o PHP a gravar os dados da sessão no disco
    // ANTES de responder ao JavaScript, evitando falhas de autenticação no redirecionamento.
    session_write_close();

    echo json_encode(["sucesso" => true]);
}
```

---
