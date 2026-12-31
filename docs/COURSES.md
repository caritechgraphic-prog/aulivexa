# Cursos online

Módulo de ensino à distância (`courses`), ao estilo do Tutor LMS, mas nativo: o Tutor LMS é um plugin de WordPress e não corre em Laravel. Pode ser ligado ou desligado em Instituições > Módulos.

## Acesso

| Papel | O que pode fazer |
|---|---|
| Administrador, diretor, coordenador | Gerir todos os cursos da escola e escolher o professor |
| Professor | Criar e gerir os seus próprios cursos |
| Aluno | Ver os cursos publicados para a sua turma ou para toda a escola |
| Encarregado e restantes papéis | Sem acesso |

## Regras

- Um curso sem turmas associadas é para toda a escola.
- Só pode ser publicado com pelo menos uma aula. Os alunos são notificados na primeira publicação.
- Uma aula fica concluída quando o aluno a marca; um questionário, quando atinge a nota mínima.
- As respostas certas não são enviadas aos alunos. Depois de responder, veem apenas quais acertaram.
- Vídeos e materiais são ligações externas. YouTube e Vimeo abrem na própria aula.
- As notas dos questionários não entram na pauta de Avaliações e Notas.

## API (`/api/v1`)

| Método | Caminho | Uso |
|---|---|---|
| GET, POST | `/courses` | Listar e criar |
| GET, PUT, DELETE | `/courses/{id}` | Ver (com aulas), editar ou publicar, remover |
| GET | `/courses/{id}/progress` | Progresso dos alunos |
| POST | `/courses/{id}/lessons` | Criar aula (`lesson`) ou questionário (`quiz`) |
| PUT, DELETE | `/courses/{id}/lessons/{lessonId}` | Editar, remover |
| PUT | `/courses/{id}/lessons/order` | Reordenar (`ids`) |
| POST | `/courses/{id}/lessons/{lessonId}/complete` | Aluno conclui a aula |
| POST | `/courses/{id}/lessons/{lessonId}/attempts` | Aluno responde ao questionário (`answers`) |
