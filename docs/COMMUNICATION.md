# Módulo de Comunicação

## Visão Geral

O módulo de Comunicação gerencia notificações do sistema, mensagens entre usuários e comunicados institucionais.

## Funcionalidades

### Notificações
- Notificações do sistema (alertas, lembretes, atualizações)
- Prioridades: baixa, normal, alta, urgente
- Ações com URL e label personalizados
- Marcar como lida individualmente ou todas de uma vez
- Contador de não lidas em tempo real

### Mensagens
- Mensagens privadas entre usuários (inbox/sent)
- Respostas em thread (parent_id)
- Anexos
- Pastas: Entrada, Enviadas, Arquivadas
- Marcar como lida automaticamente ao visualizar

### Comunicados
- Comunicados institucionais públicos
- Tipos: geral, acadêmico, financeiro, evento, emergência, manutenção
- Prioridades: baixa, normal, alta, urgente
- Público-alvo: todos, por função, por filial, por turma
- Publicação agendada e expiração
- Fixar no topo
-
## Modelos

### Notification
| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | UUID | Identificador único |
| tenant_id | UUID | Instituição (multi-tenancy) |
| user_id | UUID | Usuário destinatário |
| type | String | Tipo da notificação |
| title | String | Título |
| message | Text | Mensagem |
| data | JSON | Dados adicionais |
| read_at | Timestamp | Quando foi lida |
| action_url | String | URL de ação |
| action_label | String | Label do botão de ação |
| priority | Enum | low, normal, high, urgent |
| channels | JSON | Canais de envio |
| sent_at | Timestamp | Quando foi enviada |

### Message
| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | UUID | Identificador único |
| tenant_id | UUID | Instituição (multi-tenancy) |
| sender_id | UUID | Remetente |
| recipient_id | UUID | Destinatário |
| subject | String | Assunto |
| body | Text | Corpo da mensagem |
| read_at | Timestamp | Quando foi lida |
| parent_id | UUID | Mensagem pai (para respostas) |
| attachments | JSON | Anexos |

### Announcement
| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | UUID | Identificador único |
| tenant_id | UUID | Instituição (multi-tenancy) |
| author_id | UUID | Autor |
| title | String | Título |
| content | Text | Conteúdo completo |
| summary | Text | Resumo |
| type | Enum | general, academic, financial, event, emergency, maintenance |
| priority | Enum | low, normal, high, urgent |
| target_audience | Enum | all, roles, branches, class_groups |
| target_roles | JSON | Funções alvo |
| target_branches | JSON | Filiais alvo |
| target_class_groups | JSON | Turmas alvo |
| published_at | Timestamp | Data de publicação |
| expires_at | Timestamp | Data de expiração |
| is_pinned | Boolean | Fixado no topo |
| allow_comments | Boolean | Permitir comentários |
| attachments | JSON | Anexos |

## Endpoints da API

### Notificações
- `GET /api/v1/notifications` - Listar notificações do usuário
- `GET /api/v1/notifications/{id}` - Obter notificação
- `POST /api/v1/notifications/{id}/read` - Marcar como lida
- `POST /api/v1/notifications/mark-all-read` - Marcar todas como lidas
- `GET /api/v1/notifications/unread-count` - Contador de não lidas
- `DELETE /api/v1/notifications/{id}` - Excluir notificação

### Mensagens
- `GET /api/v1/messages` - Listar mensagens (filtro por pasta: inbox/sent/archived)
- `POST /api/v1/messages` - Enviar nova mensagem
- `GET /api/v1/messages/{id}` - Obter mensagem (marca como lida se destinatário)
- `PUT /api/v1/messages/{id}` - Atualizar mensagem (apenas remetente)
- `POST /api/v1/messages/{id}/read` - Marcar como lida
- `GET /api/v1/messages/unread-count` - Contador de não lidas na entrada
- `DELETE /api/v1/messages/{id}` - Excluir mensagem

### Comunicados
- `GET /api/v1/announcements` - Listar comunicados (filtrado por público-alvo para não-admins)
- `POST /api/v1/announcements` - Criar comunicado (admin)
- `GET /api/v1/announcements/{id}` - Obter comunicado
- `PUT /api/v1/announcements/{id}` - Atualizar comunicado (autor)
- `POST /api/v1/announcements/{id}/publish` - Publicar comunicado
- `POST /api/v1/announcements/{id}/unpublish` - Despublicar comunicado
- `DELETE /api/v1/announcements/{id}` - Excluir comunicado

## Filtros Disponíveis

### Notificações
- `type` - Filtrar por tipo
- `read` - true/false para lidas/não lidas
- `priority` - Filtrar por prioridade
- `per_page` - Itens por página

### Mensagens
- `folder` - inbox, sent, archived
- `read` - true/false
- `per_page` - Itens por página

### Comunicados
- `type` - Filtrar por tipo
- `priority` - Filtrar por prioridade
- `published` - true/false para publicados/não publicados
- `per_page` - Itens por página

## Frontend

### Páginas
- `/notifications` - Lista de notificações com filtros, seleção múltipla, ações em lote
- `/messages` - Caixa de mensagens com pastas, composição, respostas em modal
- `/announcements` - Lista de comunicados com filtros, CRUD completo para admins

### Hooks
- `useNotifications(filters)` - Query para listar notificações
- `useNotification(id)` - Query para obter notificação
- `useMarkNotificationAsRead()` - Mutation para marcar como lida
- `useMarkAllNotificationsAsRead()` - Mutation para marcar todas
- `useNotificationUnreadCount()` - Query para contador (auto-refresh 60s)
- `useDeleteNotification()` - Mutation para excluir
- `useMessages(filters)` - Query para listar mensagens
- `useMessage(id)` - Query para obter mensagem
- `useCreateMessage()` - Mutation para enviar
- `useUpdateMessage()` - Mutation para atualizar
- `useMarkMessageAsRead()` - Mutation para marcar como lida
- `useMessageUnreadCount()` - Query para contador (auto-refresh 60s)
- `useDeleteMessage()` - Mutation para excluir
- `useAnnouncements(filters)` - Query para listar comunicados
- `useAnnouncement(id)` - Query para obter comunicado
- `useCreateAnnouncement()` - Mutation para criar
- `useUpdateAnnouncement()` - Mutation para atualizar
- `usePublishAnnouncement()` - Mutation para publicar
- `useUnpublishAnnouncement()` - Mutation para despublicar
- `useDeleteAnnouncement()` - Mutation para excluir

### Integração no Layout
- Sidebar com ícones para Notificações, Mensagens, Comunicados
- Contadores de não lidas nos ícones do sidebar (futuro: real-time)
