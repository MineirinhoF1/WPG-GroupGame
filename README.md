# Projeto RPG Alfa

Este é um sistema de RPG de mesa (Tabletop RPG) baseado em navegador, projetado para ser jogado localmente com um mestre e jogadores. O sistema inclui uma interface para o mestre do jogo, uma para os jogadores, e uma tela de visualização (TV) para exibir o estado atual do jogo para todos.

O projeto utiliza PHP para o backend, um banco de dados MySQL para armazenar o estado do jogo e se integra com a IA do Google Gemini para funcionalidades assistidas por IA.

## Pré-requisitos

- Um ambiente de servidor local com suporte a PHP e MySQL. (Ex: XAMPP, WAMP, Laragon)
- Um navegador web moderno.

## Instalação Local

1.  **Copie os Arquivos:**
    - Coloque a pasta `rpalfa` dentro do diretório raiz do seu servidor web (normalmente `htdocs`, `www`, ou similar).

2.  **Crie o Banco de Dados:**
    - Acesse seu painel de gerenciamento de banco de dados (ex: phpMyAdmin).
    - Crie um novo banco de dados chamado `rpg_db`.

3.  **Importe a Estrutura do Banco:**
    - Selecione o banco de dados `rpg_db` que você acabou de criar.
    - Use a função "Importar" e selecione o arquivo `banco_completo.sql` que está dentro da pasta do projeto.
    - Execute a importação. Isso criará todas as tabelas e dados iniciais necessários.

4.  **Configure a Conexão:**
    - Abra o arquivo `config.php`.
    - Verifique se as credenciais do banco de dados correspondem às do seu ambiente local. O padrão é:
      ```php
      define('DB_HOST',      'localhost');
      define('DB_NAME',      'rpg_db');
      define('DB_USER',      'root');
      define('DB_PASS',      '');
      ```
    - Altere `DB_USER` e `DB_PASS` se o seu ambiente for diferente.

5.  **Configurar a Chave da IA:**
    - Para usar as funcionalidades de IA do mestre, você precisa de uma chave de API do Google Gemini.
    - Abra o arquivo `config.php`.
    - Substitua o valor de `GEMINI_KEY` pela sua chave:
      ```php
      define('GEMINI_KEY', 'SUA_CHAVE_API_AQUI');
      ```

6.  **Acesse o Jogo:**
    - Abra seu navegador e navegue até `http://localhost/rpalfa/`.

## Como Jogar

Existem 3 interfaces principais:

-   **Mestre:** `mestre.html` - Painel completo para o mestre do jogo controlar a narrativa, personagens, turnos e usar as ferramentas de IA.
-   **Jogador:** `jogador.html` - Interface para os jogadores visualizarem seus status, inventário e o log de mensagens.
-   **TV:** `tv.html` - Uma tela simplificada para ser exibida a todos, mostrando o log do jogo e o status dos personagens.
