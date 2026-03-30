-- ============================================================
-- IPL MANAGEMENT SYSTEM - DATABASE SCHEMA
-- Relational Schema derived from ER Diagram
-- ============================================================

CREATE DATABASE IF NOT EXISTS ipl_management;
USE ipl_management;

-- ============================================================
-- TABLE: STADIUM
-- Attributes: Stadium_ID (PK), Stadium_Name, City, Capacity
-- ============================================================
CREATE TABLE IF NOT EXISTS STADIUM (
    Stadium_ID INT AUTO_INCREMENT PRIMARY KEY,
    Stadium_Name VARCHAR(100) NOT NULL,
    City VARCHAR(100) NOT NULL,
    Capacity INT NOT NULL
);

-- ============================================================
-- TABLE: UMPIRE
-- Attributes: Umpire_ID (PK), Name, Country, Experience
-- ============================================================
CREATE TABLE IF NOT EXISTS UMPIRE (
    Umpire_ID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Country VARCHAR(100) NOT NULL,
    Experience INT NOT NULL  -- Years of experience
);

-- ============================================================
-- TABLE: TEAM
-- Attributes: Team_ID (PK), Team_Name
-- ============================================================
CREATE TABLE IF NOT EXISTS TEAM (
    Team_ID INT AUTO_INCREMENT PRIMARY KEY,
    Team_Name VARCHAR(100) NOT NULL UNIQUE
);

-- ============================================================
-- TABLE: SPONSOR
-- Attributes: Sponsor_ID (PK), Company_Name, Country
-- TITLE_SPONSOR is a specialization (subtype) of SPONSOR
-- with extra attribute: Business_Domain
-- ============================================================
CREATE TABLE IF NOT EXISTS SPONSOR (
    Sponsor_ID INT AUTO_INCREMENT PRIMARY KEY,
    Company_Name VARCHAR(100) NOT NULL,
    Country VARCHAR(100) NOT NULL,
    Is_Title_Sponsor BOOLEAN DEFAULT FALSE,
    Business_Domain VARCHAR(100) -- Only for title sponsors
);

-- ============================================================
-- TABLE: MATCH
-- Attributes: Match_ID (PK), Match_Date, Match_Type
-- ============================================================
CREATE TABLE IF NOT EXISTS `MATCH` (
    Match_ID INT AUTO_INCREMENT PRIMARY KEY,
    Match_Date DATE NOT NULL,
    Match_Type ENUM('League', 'Qualifier', 'Eliminator', 'Final', 'Super Over') NOT NULL,
    Stadium_ID INT,  -- FK to STADIUM (HOSTED_AT relationship)
    Umpire_ID INT,   -- FK to UMPIRE (OFFICIATED_BY relationship)
    FOREIGN KEY (Stadium_ID) REFERENCES STADIUM(Stadium_ID) ON DELETE SET NULL,
    FOREIGN KEY (Umpire_ID) REFERENCES UMPIRE(Umpire_ID) ON DELETE SET NULL
);

-- ============================================================
-- TABLE: PLAYED (Relationship: TEAM plays MATCH)
-- Attributes: Team_Runs, Wickets_Lost, Result
-- Cardinality: N Teams can play N Matches
-- ============================================================
CREATE TABLE IF NOT EXISTS PLAYED (
    Match_ID INT NOT NULL,
    Team_ID INT NOT NULL,
    Team_Runs INT NOT NULL DEFAULT 0,
    Wickets_Lost INT NOT NULL DEFAULT 0,
    Result ENUM('Win', 'Loss', 'Tie', 'No Result') NOT NULL,
    PRIMARY KEY (Match_ID, Team_ID),
    FOREIGN KEY (Match_ID) REFERENCES `MATCH`(Match_ID) ON DELETE CASCADE,
    FOREIGN KEY (Team_ID) REFERENCES TEAM(Team_ID) ON DELETE CASCADE
);

-- ============================================================
-- TABLE: PLAYER
-- Attributes: Player_ID (PK), Name, Nationality, Role,
--             Batting_Style, Bowling_Style
-- ============================================================
CREATE TABLE IF NOT EXISTS PLAYER (
    Player_ID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Nationality VARCHAR(100) NOT NULL,
    Role ENUM('Batsman', 'Bowler', 'All-Rounder', 'Wicket-Keeper') NOT NULL,
    Batting_Style ENUM('Right-Hand', 'Left-Hand') NOT NULL,
    Bowling_Style VARCHAR(50) DEFAULT 'N/A'
);

-- ============================================================
-- TABLE: SIGNS (Relationship: TEAM signs PLAYER)
-- Cardinality: 1 Team signs N Players
-- ============================================================
CREATE TABLE IF NOT EXISTS SIGNS (
    Team_ID INT NOT NULL,
    Player_ID INT NOT NULL,
    PRIMARY KEY (Team_ID, Player_ID),
    FOREIGN KEY (Team_ID) REFERENCES TEAM(Team_ID) ON DELETE CASCADE,
    FOREIGN KEY (Player_ID) REFERENCES PLAYER(Player_ID) ON DELETE CASCADE
);

-- ============================================================
-- TABLE: PLAYER_CONTRACT
-- Attributes: Year, Price, Role_In_Team, Retained
-- Linked via HAS_CONTRACT relationship (Player 1 -> N Contracts)
-- ============================================================
CREATE TABLE IF NOT EXISTS PLAYER_CONTRACT (
    Contract_ID INT AUTO_INCREMENT PRIMARY KEY,
    Player_ID INT NOT NULL,
    Team_ID INT NOT NULL,
    Year INT NOT NULL,
    Price DECIMAL(10, 2) NOT NULL,  -- In Crores (INR)
    Role_In_Team VARCHAR(50) NOT NULL,
    Retained BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (Player_ID) REFERENCES PLAYER(Player_ID) ON DELETE CASCADE,
    FOREIGN KEY (Team_ID) REFERENCES TEAM(Team_ID) ON DELETE CASCADE
);

-- ============================================================
-- TABLE: SPONSORED_BY (Relationship: TEAM sponsored by SPONSOR)
-- Attributes: Sponsor_Amount
-- Cardinality: 1 Sponsor -> N Teams
-- ============================================================
CREATE TABLE IF NOT EXISTS SPONSORED_BY (
    Sponsor_ID INT NOT NULL,
    Team_ID INT NOT NULL,
    Sponsor_Amount DECIMAL(12, 2) NOT NULL,
    PRIMARY KEY (Sponsor_ID, Team_ID),
    FOREIGN KEY (Sponsor_ID) REFERENCES SPONSOR(Sponsor_ID) ON DELETE CASCADE,
    FOREIGN KEY (Team_ID) REFERENCES TEAM(Team_ID) ON DELETE CASCADE
);

-- ============================================================
-- SAMPLE DATA INSERTS
-- ============================================================

-- Stadiums
INSERT INTO STADIUM (Stadium_Name, City, Capacity) VALUES
('Wankhede Stadium', 'Mumbai', 33108),
('M. Chinnaswamy Stadium', 'Bengaluru', 40000),
('Eden Gardens', 'Kolkata', 68000),
('Narendra Modi Stadium', 'Ahmedabad', 132000),
('MA Chidambaram Stadium', 'Chennai', 50000);

-- Umpires
INSERT INTO UMPIRE (Name, Country, Experience) VALUES
('Aleem Dar', 'Pakistan', 22),
('Marais Erasmus', 'South Africa', 15),
('Richard Kettleborough', 'England', 12),
('Kumar Dharmasena', 'Sri Lanka', 18),
('Nitin Menon', 'India', 10);

-- Teams
INSERT INTO TEAM (Team_Name) VALUES
('Mumbai Indians'),
('Chennai Super Kings'),
('Royal Challengers Bengaluru'),
('Kolkata Knight Riders'),
('Delhi Capitals'),
('Rajasthan Royals'),
('Sunrisers Hyderabad'),
('Punjab Kings');

-- Sponsors
INSERT INTO SPONSOR (Company_Name, Country, Is_Title_Sponsor, Business_Domain) VALUES
('Tata Group', 'India', TRUE, 'Conglomerate'),
('Dream11', 'India', FALSE, NULL),
('CEAT Tyres', 'India', FALSE, NULL),
('MRF Tyres', 'India', FALSE, NULL),
('DLF', 'India', FALSE, NULL);

-- Matches
INSERT INTO `MATCH` (Match_Date, Match_Type, Stadium_ID, Umpire_ID) VALUES
('2024-03-22', 'League', 1, 1),
('2024-03-24', 'League', 3, 2),
('2024-03-26', 'League', 5, 3),
('2024-03-28', 'League', 2, 4),
('2024-04-15', 'Qualifier', 4, 5),
('2024-05-26', 'Final', 4, 1);

-- Players
INSERT INTO PLAYER (Name, Nationality, Role, Batting_Style, Bowling_Style) VALUES
('Rohit Sharma', 'Indian', 'Batsman', 'Right-Hand', 'N/A'),
('Virat Kohli', 'Indian', 'Batsman', 'Right-Hand', 'N/A'),
('MS Dhoni', 'Indian', 'Wicket-Keeper', 'Right-Hand', 'N/A'),
('Jasprit Bumrah', 'Indian', 'Bowler', 'Right-Hand', 'Right-arm Fast'),
('Ravindra Jadeja', 'Indian', 'All-Rounder', 'Left-Hand', 'Left-arm Spin'),
('KL Rahul', 'Indian', 'Wicket-Keeper', 'Right-Hand', 'N/A'),
('Hardik Pandya', 'Indian', 'All-Rounder', 'Right-Hand', 'Right-arm Medium'),
('Suryakumar Yadav', 'Indian', 'Batsman', 'Right-Hand', 'N/A'),
('Shreyas Iyer', 'Indian', 'Batsman', 'Right-Hand', 'N/A'),
('Rishabh Pant', 'Indian', 'Wicket-Keeper', 'Left-Hand', 'N/A');

-- SIGNS (Team - Player mapping)
INSERT INTO SIGNS (Team_ID, Player_ID) VALUES
(1, 1), (1, 4), (1, 7), (1, 8),
(2, 3), (2, 5),
(3, 2),
(4, 9),
(5, 10),
(6, 6);

-- PLAYED (Match results)
INSERT INTO PLAYED (Match_ID, Team_ID, Team_Runs, Wickets_Lost, Result) VALUES
(1, 1, 189, 4, 'Win'),
(1, 2, 175, 8, 'Loss'),
(2, 3, 204, 5, 'Win'),
(2, 4, 198, 7, 'Loss'),
(3, 5, 160, 9, 'Loss'),
(3, 2, 163, 6, 'Win'),
(4, 6, 171, 5, 'Win'),
(4, 7, 168, 8, 'Loss'),
(5, 1, 210, 3, 'Win'),
(5, 3, 205, 6, 'Loss'),
(6, 1, 214, 4, 'Win'),
(6, 2, 197, 7, 'Loss');

-- PLAYER_CONTRACT
INSERT INTO PLAYER_CONTRACT (Player_ID, Team_ID, Year, Price, Role_In_Team, Retained) VALUES
(1, 1, 2024, 16.00, 'Captain', TRUE),
(4, 1, 2024, 12.00, 'Lead Pacer', TRUE),
(7, 1, 2024, 15.00, 'All-Rounder', TRUE),
(8, 1, 2024, 8.00, 'Batsman', FALSE),
(3, 2, 2024, 12.00, 'Captain/WK', TRUE),
(5, 2, 2024, 18.00, 'All-Rounder', TRUE),
(2, 3, 2024, 21.00, 'Captain', TRUE),
(9, 4, 2024, 12.25, 'Captain', FALSE),
(10, 5, 2024, 16.00, 'Captain/WK', FALSE),
(6, 6, 2024, 14.00, 'Captain/WK', FALSE);

-- SPONSORED_BY
INSERT INTO SPONSORED_BY (Sponsor_ID, Team_ID, Sponsor_Amount) VALUES
(1, 1, 50.00), (1, 2, 45.00),
(2, 3, 30.00), (2, 4, 28.00),
(3, 5, 20.00), (4, 6, 22.00),
(5, 7, 18.00), (5, 8, 15.00);
