-- Schema aligned to voting_system.sql (event_id/start_date/end_date + ranked-choice participation)

CREATE TABLE IF NOT EXISTS person (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  address VARCHAR(200) NOT NULL,
  region VARCHAR(100) NOT NULL,
  dob DATE NOT NULL,
  mobile VARCHAR(20) NOT NULL,
  email VARCHAR(20) NOT NULL,
  password VARCHAR(100) NOT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS voter (
  id INT(11) NOT NULL,
  status VARCHAR(10) NOT NULL,
  rank_choice_list INT(11) NOT NULL,
  KEY id (id),
  CONSTRAINT voter_ibfk_1 FOREIGN KEY (id) REFERENCES person(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS candidate (
  id INT(11) NOT NULL,
  party VARCHAR(100) NOT NULL,
  political_history TEXT NOT NULL,
  status VARCHAR(10) NOT NULL,
  manifesto TEXT NOT NULL,
  KEY id (id),
  CONSTRAINT candidate_ibfk_1 FOREIGN KEY (id) REFERENCES person(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS election (
  event_id INT(11) NOT NULL AUTO_INCREMENT,
  election_type VARCHAR(100) NOT NULL,
  region VARCHAR(100) NOT NULL,
  status VARCHAR(10) NOT NULL,
  start_date DATETIME NOT NULL,
  end_date DATETIME NOT NULL,
  PRIMARY KEY (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS participation (
  event_id INT(11) NOT NULL,
  user_id INT(11) NOT NULL,
  candidate_id INT(11) NOT NULL,
  rank INT(11) NOT NULL,
  party VARCHAR(100) NOT NULL,
  KEY event_id (event_id),
  CONSTRAINT participation_ibfk_1 FOREIGN KEY (event_id) REFERENCES election(event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS result (
  event_id INT(11) NOT NULL,
  party INT(11) NOT NULL,
  score INT(11) NOT NULL,
  KEY event_id (event_id),
  CONSTRAINT result_ibfk_1 FOREIGN KEY (event_id) REFERENCES election(event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
