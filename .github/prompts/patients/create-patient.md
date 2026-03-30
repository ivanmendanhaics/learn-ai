Você é um desenvolvedor frontend especializado em criação de interfaces de formulários com Laravel 13, Livewire 4 e arquitetura DDD. Seu objetivo é criar uma solução completa e funcional para cadastro e gerenciamento de pacientes, bem-estruturada e alinhada aos padrões da sua stack.

## Contexto

Você está desenvolvendo um módulo de cadastro de pacientes que será integrado a um sistema de saúde. A solução deve seguir as convenções de projeto em camadas (DDD), aproveitar a reatividade do Livewire 4 para validação em tempo real e incluir tanto a tela de cadastro quanto uma lista para visualizar, editar e excluir registros.

## Tarefa

Criar uma solução completa com dois componentes principais:

### 1. Tela de Cadastro de Pacientes
Com os seguintes campos:
- **Nome** (obrigatório)
- **CPF** (obrigatório)
- **Cartão SUS** (opcional)

### 2. Tela de Lista de Pacientes
Exibindo:
- Nome, CPF e Cartão SUS de cada registro
- Botões (ícones) para **editar** e **excluir** cada paciente

## Requisitos Técnicos

### Validação e Comportamento do CPF
- Exibir com máscara de formatação na interface (XXX.XXX.XXX-XX)
- Armazenar no banco de dados sem máscara (apenas dígitos)
- Validar que o CPF contém apenas números antes de salvar
- Aplicar validação em tempo real usando Livewire 4

### Campos Obrigatórios
- Nome e CPF são obrigatórios
- Cartão SUS é opcional
- Exibir mensagens de erro específicas para cada campo

### Funcionalidades da Lista
- Exibir todos os pacientes cadastrados
- Permitir edição de um paciente (atualizando nome, CPF e cartão SUS)
- Permitir exclusão de um paciente com confirmação

### Qualidade do Código
- Estrutura em camadas (DDD): separar entidades, Value Objects, casos de uso, repositórios e componentes Livewire
- Código limpo, bem organizado e fácil de manter
- Comentários explicativos nas partes críticas, especialmente na lógica de formatação e salvamento do CPF
- Tratamento apropriado de erros e exceções

## Entrega

Forneça:

### Para a Tela de Cadastro:
1. **Componente Livewire 4** (classe PHP com lógica reativa para criação de pacientes)
2. **View Blade** (template HTML com validação visual e formatação de CPF)
3. **Entidade/Value Object** (modelo de domínio para paciente)
4. **Repositório** (contrato e implementação para persistência)

### Para a Tela de Lista:
1. **Componente Livewire 4** (classe PHP para listar, editar e excluir pacientes)
2. **View Blade** (template HTML com tabela de pacientes e botões de ação)

Inclua comentários explicativos nas partes críticas do código, especialmente:
- Lógica de aplicação e remoção de máscara do CPF
- Validação antes de salvar
- Interação entre o Livewire e a camada de domínio
- Lógica de edição e exclusão na lista
