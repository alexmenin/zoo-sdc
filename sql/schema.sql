-- ============================================================
-- BANCO DE DADOS: zoo_sdc
-- ============================================================

CREATE DATABASE IF NOT EXISTS zoo_sdc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zoo_sdc;

CREATE TABLE IF NOT EXISTS colaboradores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  apelido VARCHAR(50) NOT NULL,
  nome_completo VARCHAR(150) NOT NULL,
  celular VARCHAR(20),
  email VARCHAR(150) UNIQUE NOT NULL,
  funcao VARCHAR(100),
  senha_hash VARCHAR(255),
  google_id VARCHAR(100),
  apple_id VARCHAR(100),
  acesso ENUM('ZOO_SDC','CETRAS','TODOS') DEFAULT 'ZOO_SDC',
  perm_cadastros TINYINT(1) DEFAULT 1,
  perm_manutencoes TINYINT(1) DEFAULT 1,
  perm_lancamentos TINYINT(1) DEFAULT 1,
  perm_relatorios TINYINT(1) DEFAULT 1,
  ativo TINYINT(1) DEFAULT 1,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS especies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome_cientifico VARCHAR(150) NOT NULL,
  nome_popular VARCHAR(150) NOT NULL,
  classe ENUM('Anfibios','Aves','Mamiferos','Peixes','Repteis','Artropode') NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS recintos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('Aquario','Terrario','Treino de Voo','Padrao','Piquete','Sala','Tanque','Gaiola','Caixa','Baia') NOT NULL,
  identificacao VARCHAR(100) NOT NULL,
  setor ENUM('Apoio','Exposicao','Extra','Manutencao de Animais','Reabilitacao','Recepcao e Triagem','Reproducao','Quarentena','Veterinario') NOT NULL,
  area_total_m2 DECIMAL(10,2),
  altura DECIMAL(10,2),
  area_tanque_m2 DECIMAL(10,2),
  area_cambiamento_m2 DECIMAL(10,2),
  area_maternidade_m2 DECIMAL(10,2),
  descricao TEXT,
  descricao_do TEXT,
  ativo TINYINT(1) DEFAULT 1,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS conveniados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome_fantasia VARCHAR(150),
  razao_social VARCHAR(150) NOT NULL,
  cnpj_cpf VARCHAR(20) UNIQUE,
  ie_rg VARCHAR(30),
  endereco VARCHAR(255),
  fone VARCHAR(30),
  email VARCHAR(150),
  participacao ENUM('Esporadica','Mensal') DEFAULT 'Mensal',
  valor DECIMAL(10,2),
  prazo_inicio DATE,
  prazo_fim DATE,
  observacoes TEXT,
  ativo TINYINT(1) DEFAULT 1,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS alimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  tipo ENUM('Fruta','Legume','Verdura','Racao','Graos','Concentrados') NOT NULL,
  unidade ENUM('liquido','solido','po') NOT NULL,
  extrato_etereo DECIMAL(8,3),
  gordura DECIMAL(8,3),
  caloria DECIMAL(8,3),
  proteina DECIMAL(8,3),
  carboidrato DECIMAL(8,3),
  vitaminas VARCHAR(255),
  amoniaco DECIMAL(8,3),
  acidos_graxos DECIMAL(8,3),
  ativo TINYINT(1) DEFAULT 1,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS animais (
  id INT AUTO_INCREMENT PRIMARY KEY,
  unidade ENUM('Individuo','Grupo') NOT NULL,
  especie_id INT NOT NULL,
  recinto_id INT,
  nome_popular VARCHAR(100),
  nome_cientifico VARCHAR(150),
  apelido VARCHAR(100),
  numero_microchip VARCHAR(50),
  numero_anilha VARCHAR(50),
  sexo ENUM('Femea','Macho','Indeterminado') DEFAULT 'Indeterminado',
  codigo_gefau VARCHAR(50),
  origem_custo ENUM('Convenio','Apadrinhamento PF','Rec Proprio'),
  conveniado_id INT,
  freq_pesagem_dias INT DEFAULT 180,
  freq_exame_sangue_dias INT,
  freq_exame_fezes_dias INT,
  freq_checkup_dias INT,
  freq_vermifugacao_dias INT,
  freq_condicionamento_dias INT,
  freq_enriquecimento_dias INT,
  alimentacao_tipo ENUM('Diaria','Espacada') DEFAULT 'Diaria',
  ciclo_alimentar_dias INT,
  digestao_dias INT,
  liberado_interacao TINYINT(1) DEFAULT 0,
  interacao_vezes_dia INT,
  interacao_intervalo_min INT,
  data_entrada DATE,
  estado_entrada ENUM('Doente/Ferido','Material Biologico','Morto','Taxidermizado','Vivo'),
  origem_entrada ENUM('Abandono','Apreensao','Aquisicao NF','Captura Autorizada','Deposito Judicial','Doacao Origem Legal','Emprestimo','Entrega Espontanea Guarda Irregular','Entrega Espontanea Resgate nao autorizado','Importacao','Resgate por orgao ou particular autorizado','Transferencia entre empreendimentos'),
  documento_origem VARCHAR(255),
  pais_origem VARCHAR(100) DEFAULT 'Brasil',
  uf_origem VARCHAR(2),
  municipio_origem VARCHAR(100),
  data_saida DATE,
  tipo_declaracao_saida ENUM('Descarte Animal Morto','Devolucao de Animal Regular','Devolucao Decisao Judicial','Doacao Animais Isentos de Autorizacao','Exportacao','Fuga','Furto/Roubo','Isca Viva','Obito por Predacao','Retorno a Natureza','Transferencia entre Empreendimentos','Emprestimo'),
  estado_saida ENUM('Doente/Ferido','Material Biologico','Morto','Taxidermizado','Vivo'),
  tipo_destino VARCHAR(100),
  nome_destino VARCHAR(150),
  documento_destino VARCHAR(255),
  observacoes_saida TEXT,
  ativo TINYINT(1) DEFAULT 1,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (especie_id) REFERENCES especies(id),
  FOREIGN KEY (recinto_id) REFERENCES recintos(id),
  FOREIGN KEY (conveniado_id) REFERENCES conveniados(id)
);

CREATE TABLE IF NOT EXISTS procedimentos_tipos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  classe ENUM('Todos','Anfibios','Aves','Mamiferos','Peixes','Repteis','Artropode') DEFAULT 'Todos',
  ativo TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS procedimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  animal_id INT,
  especie_id INT,
  todos_individuo TINYINT(1) DEFAULT 0,
  colaborador_id INT NOT NULL,
  tipo_procedimento_id INT,
  status ENUM('Rotina','Emergencia','Checkup','Pre-anestesico','Pos Operatorio') NOT NULL,
  social ENUM('Isolado','Grupo') DEFAULT 'Isolado',
  local ENUM('Ambulatorio','Recinto','Quarentena') NOT NULL,
  data_hora DATETIME NOT NULL,
  motivo_atendimento TEXT,
  contencao ENUM('Manual','Puca','Caixa de prensa','Pinca','Cambao','Sem contencao'),
  relato_alteracoes TEXT,
  historico_medico TEXT,
  microchip_conferido VARCHAR(10),
  medicamento_atual TEXT,
  peso DECIMAL(8,3),
  temperatura DECIMAL(5,2),
  freq_cardiaca INT,
  freq_respiratoria INT,
  estado_corporal ENUM('Caquetico','Magro','Ideal','Sobrepeso','Obeso'),
  nivel_consciencia ENUM('Alerta','Ativo','Letargico','Prostrado','Inconsciente'),
  hidratacao ENUM('Normal','Leve desidratacao','Moderada','Severa'),
  mucosa ENUM('Rosada normal','Palida','Hiperemca Avermelhada','Canotica arroxeada','Ictericas Amarelada'),
  sintomas JSON,
  exames_realizados TEXT,
  descricao_tecnica TEXT,
  observacoes TEXT,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES animais(id),
  FOREIGN KEY (colaborador_id) REFERENCES colaboradores(id)
);

CREATE TABLE IF NOT EXISTS procedimentos_anexos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  procedimento_id INT NOT NULL,
  arquivo VARCHAR(255) NOT NULL,
  tipo VARCHAR(50),
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (procedimento_id) REFERENCES procedimentos(id)
);

CREATE TABLE IF NOT EXISTS manutencoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  data_inclusao DATE NOT NULL,
  tipo_servico JSON NOT NULL,
  local VARCHAR(150),
  prioridade ENUM('Baixa','Media','Urgente') DEFAULT 'Media',
  titulo VARCHAR(200) NOT NULL,
  descricao TEXT,
  materiais_necessarios TEXT,
  status ENUM('Pendente','Concluido') DEFAULT 'Pendente',
  data_baixa DATETIME,
  hora_baixa TIME,
  executor_id INT,
  observacoes_baixa TEXT,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (executor_id) REFERENCES colaboradores(id)
);

CREATE TABLE IF NOT EXISTS agenda_visitas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  data_visita DATE NOT NULL,
  periodo ENUM('Manha','Tarde') NOT NULL,
  quantidade_visitantes INT NOT NULL,
  faixa_etaria VARCHAR(50),
  alimentacao TINYINT(1) DEFAULT 0,
  responsavel VARCHAR(150),
  contato VARCHAR(100),
  observacoes TEXT,
  status ENUM('Agendado','Confirmado','Cancelado','Realizado') DEFAULT 'Agendado',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS feriados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  data DATE NOT NULL UNIQUE,
  descricao VARCHAR(100)
);

CREATE TABLE IF NOT EXISTS alimentacao_repteis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  colaborador_id INT NOT NULL,
  data_hora DATETIME NOT NULL,
  especie_id INT NOT NULL,
  animal_id INT,
  alimento_id INT NOT NULL,
  peso DECIMAL(8,3),
  tipo ENUM('Vivo','Abatido','Preparado') NOT NULL,
  sobra DECIMAL(8,3),
  observacoes TEXT,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (colaborador_id) REFERENCES colaboradores(id),
  FOREIGN KEY (especie_id) REFERENCES especies(id),
  FOREIGN KEY (animal_id) REFERENCES animais(id),
  FOREIGN KEY (alimento_id) REFERENCES alimentos(id)
);

CREATE TABLE IF NOT EXISTS interacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  colaborador_id INT NOT NULL,
  especie_id INT NOT NULL,
  animal_id INT,
  data_hora DATETIME NOT NULL,
  tempo_manejo_min INT,
  tipo_manejo ENUM('Maos do Profissional','Maos do Visitante') NOT NULL,
  publico ENUM('Coletivo','Individual') NOT NULL,
  sinal_estresse ENUM('Nao','Moderado','Sim') DEFAULT 'Nao',
  observacoes TEXT,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (colaborador_id) REFERENCES colaboradores(id),
  FOREIGN KEY (especie_id) REFERENCES especies(id),
  FOREIGN KEY (animal_id) REFERENCES animais(id)
);

CREATE TABLE IF NOT EXISTS dietas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  animal_id INT NOT NULL,
  alimento_id INT NOT NULL,
  quantidade DECIMAL(8,3),
  unidade_medida VARCHAR(20),
  frequencia VARCHAR(100),
  observacoes TEXT,
  ativo TINYINT(1) DEFAULT 1,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES animais(id),
  FOREIGN KEY (alimento_id) REFERENCES alimentos(id)
);

CREATE TABLE IF NOT EXISTS enriquecimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  animal_id INT NOT NULL,
  colaborador_id INT NOT NULL,
  data_hora DATETIME NOT NULL,
  descricao TEXT NOT NULL,
  foto VARCHAR(255),
  assinatura_profissional VARCHAR(255),
  observacoes TEXT,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (animal_id) REFERENCES animais(id),
  FOREIGN KEY (colaborador_id) REFERENCES colaboradores(id)
);

CREATE INDEX idx_animais_especie ON animais(especie_id);
CREATE INDEX idx_animais_recinto ON animais(recinto_id);
CREATE INDEX idx_procedimentos_animal ON procedimentos(animal_id);
CREATE INDEX idx_procedimentos_data ON procedimentos(data_hora);
CREATE INDEX idx_agenda_data ON agenda_visitas(data_visita);
CREATE INDEX idx_alimentacao_data ON alimentacao_repteis(data_hora);
CREATE INDEX idx_manutencoes_prioridade ON manutencoes(prioridade, status);
