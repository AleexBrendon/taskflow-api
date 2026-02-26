# TaskFlow API

API RESTful para gerenciamento de Projetos e Tarefas, desenvolvida com Laravel 11 e autenticação via Sanctum.

---

## 🚀 Tecnologias Utilizadas

- PHP 8+
- Laravel 11
- Laravel Sanctum (Autenticação)
- PostgreSQL
- RESTful API
- Policies (Autorização)
- Form Requests (Validação)

---

## 📌 Funcionalidades

- Registro e login de usuários
- Autenticação via Token (Sanctum)
- CRUD completo de Projetos
- CRUD completo de Tarefas
- Relacionamento 1:N (User → Projects → Tasks)
- Autorização por usuário (Policies)
- Soft Deletes
- Paginação

---

## 🔐 Autenticação

A API utiliza autenticação via Bearer Token.

### Registro

POST `/api/v1/auth/register`

```json
{
  "name": "Usuário",
  "email": "user@email.com",
  "password": "123456",
  "password_confirmation": "123456"
}