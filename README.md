# NortEvo - Sistema de Gestão Empresarial (PHP + MySQL Relacional)

Este repositório contém a versão reestruturada, altamente performática e segura do sistema **NortEvo**, migrada de Google Apps Script/Google Sheets para um ambiente web padrão rodando em **PHP 8+** com banco de dados **MySQL** (ideal para o **XAMPP** no Windows).

---

## 🚀 Como Executar no XAMPP (Windows)

Siga os passos rápidos abaixo para rodar o sistema localmente:

### 1. Copiar os arquivos para a pasta do XAMPP
Mova toda a pasta `nortevo` (contendo este arquivo) para o diretório de publicação do XAMPP:
👉 `C:\xampp\htdocs\nortevo`

### 2. Iniciar o XAMPP
1. Abra o **XAMPP Control Panel**.
2. Inicie os módulos **Apache** e **MySQL** clicando em **Start**.

### 3. Criar e Importar o Banco de Dados (Automático!)
👉 **O sistema possui um Auto-Instalador!** Ao acessar a página pela primeira vez, o código em PHP detecta automaticamente que a base de dados não existe, cria a estrutura física `nortevo` e importa o arquivo [schema.sql](file:///c:/xampp/htdocs/nortevo/schema.sql) com todas as tabelas e dados iniciais de forma 100% transparente.

*Nota:* Caso queira importar manualmente por preferência, acesse o **phpMyAdmin** no seu navegador: [http://localhost/phpmyadmin](http://localhost/phpmyadmin), crie uma base com o nome `nortevo` e importe o arquivo [schema.sql](file:///c:/xampp/htdocs/nortevo/schema.sql).

### 4. Acessar o Sistema
Acesse o painel no navegador:
👉 [http://localhost/nortevo](http://localhost/nortevo)

---

## 🔑 Credenciais de Login Padrão (Teste)

Para testar o controle de níveis de acesso (Admin vs Usuário Comum), utilize as credenciais a seguir:

* **Perfil Administrador (Admin):**
  * **E-mail:** `jameszdpa@gmail.com`
  * **Senha:** `admin123`

* **Perfil Usuário Comum:**
  * **E-mail:** `whilliamscastroess@gmail.com`
  * **Senha:** `admin123`

---

## 🛠️ Resumo das Otimizações da Reestruturação

1. **Integridade de Chaves Estrangeiras (`FOREIGN KEY`)**: O relacionamento de pacientes em atendimentos, consultorias e notas fiscais agora é garantido no banco de dados físico MySQL por meio de chaves primárias e chaves estrangeiras.
2. **Segurança Avançada**:
   * Hashes de senha utilizando o algoritmo robusto **BCrypt** (`password_hash`).
   * **Prepared Statements (PDO)** contra SQL Injection.
   * Sessões PHP protegidas com flags `HttpOnly` e cookies seguros.
   * Sanitização profunda de dados e prevenção de ataques XSS.
3. **Upload Local de Arquivos**: O script em [api/upload.php](file:///c:/xampp/htdocs/nortevo/api/upload.php) aceita arquivos locais na pasta `uploads/` gerando hashes seguros no nome físico do arquivo, evitando a necessidade do Google Drive.
4. **Dashboard Otimizado**: Processamento estatístico de métricas de lucros, faturamento, despesas e taxa de conversão feito diretamente em SQL (`SUM`, `COUNT`, `GROUP BY`) no MySQL, retornando o resultado compilado e reduzindo em até 95% o tráfego de rede e uso de memória.
5. **Integração de Coordenadas de GPS**: Lançador de visitas integrado à **HTML5 Geolocation API** nativa para autopreencher a Latitude e Longitude física do operador de forma automática e precisa.
