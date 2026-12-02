USE AI_Freelance_DB;



INSERT INTO Users (FullName, Email, PasswordHash, UserRole, Phone, AccountStatus) VALUES

('Kavindu Bandara',     'kavindu.bandara@aihub.lk',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001001', 'Active'),
('Nethmi Karunaratne',  'nethmi.k@aihub.lk',            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001002', 'Active'),
('Sahan Weerasinghe',   'sahan.w@aihub.lk',             '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001003', 'Active'),
('Dinithi Senanayake',  'dinithi.s@aihub.lk',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001004', 'Active'),
('Ravindu Liyanage',    'ravindu.l@aihub.lk',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001005', 'Active'),
('Thilini Herath',      'thilini.h@aihub.lk',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001006', 'Active'),
('Isuru Ranasinghe',    'isuru.r@aihub.lk',             '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001007', 'Active'),
('Chamodi Pathirana',   'chamodi.p@aihub.lk',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001008', 'Active'),
('Pasindu Samarasinghe','pasindu.s@aihub.lk',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001009', 'Active'),
('Hiruni Wijesinghe',   'hiruni.w@aihub.lk',            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Freelancer', '0712001010', 'Active'),


('Arjuna De Silva',     'arjuna.desilva@ceylontech.lk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002001', 'Active'),
('Malsha Mendis',       'malsha.mendis@finpulse.io',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002002', 'Active'),
('Dinesh Ratnayake',    'dinesh@medivision.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002003', 'Active'),
('Claire Henderson',    'claire@retailspark.co.uk',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002004', 'Active'),
('RohanPeiris',         'rohan.peiris@agrosmart.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002005', 'Active'),
('Elena Rostova',       'elena@nordiccloud.se',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002006', 'Active'),
('Marcus Vance',        'mvance@nexgenlogistics.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002007', 'Active'),
('Shalini Fonseka',     'shalini@edusphere.lk',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002008', 'Active'),
('Kenji Takahashi',     'kenji@sakurarobotics.jp',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002009', 'Active'),
('Tariq Al-Mansoor',    'tariq@gulfventures.ae',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client',     '0773002010', 'Active');



INSERT INTO Freelancers (UserID, Headline, Bio, HourlyRate, ExperienceYears, AverageRating) VALUES
((SELECT UserID FROM Users WHERE Email = 'kavindu.bandara@aihub.lk'), 'Senior RAG & LLM Systems Engineer', 'Specializes in Retrieval-Augmented Generation pipelines, vector databases, and enterprise chatbots.', 48.00, 6, 4.90),
((SELECT UserID FROM Users WHERE Email = 'nethmi.k@aihub.lk'),        'Computer Vision & Medical Imaging Specialist', 'Develops automated diagnostic image segmentation and real-time video analytics models.', 52.00, 7, 4.85),
((SELECT UserID FROM Users WHERE Email = 'sahan.w@aihub.lk'),         'MLOps & Cloud AI Deployment Engineer', 'Automates model CI/CD pipelines, Docker/Kubernetes inference endpoints, and drift monitoring.', 45.00, 5, 4.75),
((SELECT UserID FROM Users WHERE Email = 'dinithi.s@aihub.lk'),       'Conversational AI & Voice Bot Developer', 'Builds multilingual customer support voice assistants and intent classification models.', 36.00, 4, 4.80),
((SELECT UserID FROM Users WHERE Email = 'ravindu.l@aihub.lk'),       'Reinforcement Learning & Robotics Engineer', 'Designs simulation environments and control policies for autonomous navigation.', 60.00, 8, 4.95),
((SELECT UserID FROM Users WHERE Email = 'thilini.h@aihub.lk'),       'Predictive Analytics & FinTech Modeler', 'Creates credit risk scoring, fraud detection, and algorithmic forecasting solutions.', 44.00, 5, 4.70),
((SELECT UserID FROM Users WHERE Email = 'isuru.r@aihub.lk'),         'Generative Media & Diffusion Specialist', 'Customizes Stable Diffusion workflows, LoRA training, and brand visual generation tools.', 34.00, 3, 4.65),
((SELECT UserID FROM Users WHERE Email = 'chamodi.p@aihub.lk'),       'AI Data Engineering & ETL Architect', 'Builds scalable data lakes and feature stores to power production ML systems.', 40.00, 5, 4.80),
((SELECT UserID FROM Users WHERE Email = 'pasindu.s@aihub.lk'),       'Edge AI & Embedded Vision Developer', 'Optimizes quantized neural networks for Raspberry Pi, Jetson, and mobile devices.', 46.00, 6, 4.88),
((SELECT UserID FROM Users WHERE Email = 'hiruni.w@aihub.lk'),        'AI Product Strategist & Prompt Architect', 'Audits business workflows and designs reliable agentic AI automations.', 32.00, 3, 4.60);



INSERT INTO Clients (UserID, CompanyName, Industry, Country) VALUES
((SELECT UserID FROM Users WHERE Email = 'arjuna.desilva@ceylontech.lk'), 'CeylonTech Innovations',   'Software & IT Services',   'Sri Lanka'),
((SELECT UserID FROM Users WHERE Email = 'malsha.mendis@finpulse.io'),    'FinPulse Analytics',       'Financial Technology',     'Singapore'),
((SELECT UserID FROM Users WHERE Email = 'dinesh@medivision.com'),        'MediVision Diagnostics',   'Healthcare & Biotech',     'United States'),
((SELECT UserID FROM Users WHERE Email = 'claire@retailspark.co.uk'),     'RetailSpark Commerce',     'E-Commerce & Retail',      'United Kingdom'),
((SELECT UserID FROM Users WHERE Email = 'rohan.peiris@agrosmart.lk'),    'AgroSmart Solutions',      'AgriTech',                 'Sri Lanka'),
((SELECT UserID FROM Users WHERE Email = 'elena@nordiccloud.se'),         'NordicCloud Systems',      'Cloud Infrastructure',     'Sweden'),
((SELECT UserID FROM Users WHERE Email = 'mvance@nexgenlogistics.com'),   'NexGen Global Logistics',  'Supply Chain & Logistics', 'Germany'),
((SELECT UserID FROM Users WHERE Email = 'shalini@edusphere.lk'),         'EduSphere Digital',        'EdTech',                   'Sri Lanka'),
((SELECT UserID FROM Users WHERE Email = 'kenji@sakurarobotics.jp'),      'Sakura Robotics Corp',     'Manufacturing & Robotics', 'Japan'),
((SELECT UserID FROM Users WHERE Email = 'tariq@gulfventures.ae'),        'GulfVentures Holding',     'Venture Capital & Real Estate', 'United Arab Emirates');
GO


MERGE AI_Skills AS target
USING (VALUES
    ('Python for Machine Learning', 'Machine Learning'),
    ('LLM Fine-Tuning',             'Generative AI'),
    ('Prompt Engineering',          'Generative AI'),
    ('Object Detection',            'Computer Vision'),
    ('Image Classification',        'Computer Vision'),
    ('Sentiment Analysis',          'Natural Language Processing'),
    ('Text Summarization',          'Natural Language Processing'),
    ('Time-Series Forecasting',     'Data Analytics'),
    ('Neural Network Design',       'Deep Learning'),
    ('Model Training with PyTorch', 'Deep Learning')
) AS source (SkillName, Category)
ON target.SkillName = source.SkillName
WHEN NOT MATCHED THEN
    INSERT (SkillName, Category) VALUES (source.SkillName, source.Category);
GO

INSERT INTO Freelancer_Skills (FreelancerID, SkillID, ProficiencyLevel)
SELECT f.FreelancerID, s.SkillID, v.Prof
FROM (VALUES
    ('kavindu.bandara@aihub.lk', 'LLM Fine-Tuning',             'Expert'),
    ('kavindu.bandara@aihub.lk', 'Prompt Engineering',          'Expert'),
    ('nethmi.k@aihub.lk',        'Image Classification',        'Expert'),
    ('nethmi.k@aihub.lk',        'Object Detection',            'Expert'),
    ('sahan.w@aihub.lk',         'Python for Machine Learning', 'Expert'),
    ('sahan.w@aihub.lk',         'Model Training with PyTorch', 'Intermediate'),
    ('dinithi.s@aihub.lk',       'Sentiment Analysis',          'Expert'),
    ('dinithi.s@aihub.lk',       'Text Summarization',          'Expert'),
    ('ravindu.l@aihub.lk',       'Neural Network Design',       'Expert'),
    ('ravindu.l@aihub.lk',       'Model Training with PyTorch', 'Expert'),
    ('thilini.h@aihub.lk',       'Time-Series Forecasting',     'Expert'),
    ('thilini.h@aihub.lk',       'Python for Machine Learning', 'Expert'),
    ('isuru.r@aihub.lk',         'Prompt Engineering',          'Expert'),
    ('isuru.r@aihub.lk',         'Image Classification',        'Intermediate'),
    ('chamodi.p@aihub.lk',       'Python for Machine Learning', 'Expert'),
    ('chamodi.p@aihub.lk',       'Time-Series Forecasting',     'Intermediate'),
    ('pasindu.s@aihub.lk',       'Object Detection',            'Expert'),
    ('pasindu.s@aihub.lk',       'Neural Network Design',       'Intermediate'),
    ('hiruni.w@aihub.lk',        'Prompt Engineering',          'Expert'),
    ('hiruni.w@aihub.lk',        'Text Summarization',          'Intermediate')
) AS v(Email, SkillName, Prof)
JOIN Users u       ON u.Email = v.Email
JOIN Freelancers f ON f.UserID = u.UserID
JOIN AI_Skills s   ON s.SkillName = v.SkillName
WHERE NOT EXISTS (
    SELECT 1 FROM Freelancer_Skills fs
    WHERE fs.FreelancerID = f.FreelancerID AND fs.SkillID = s.SkillID
);
GO

IF OBJECT_ID('sp_SearchFreelancersBySkill', 'P') IS NOT NULL
    DROP PROCEDURE sp_SearchFreelancersBySkill;
GO

CREATE PROCEDURE sp_SearchFreelancersBySkill
    @SkillKeyword VARCHAR(100)
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        f.FreelancerID,
        u.FullName,
        u.Email,
        u.Phone,
        f.Headline,
        f.Bio,
        f.HourlyRate,
        f.ExperienceYears,
        f.AverageRating,
        s.SkillID,
        s.SkillName,
        s.Category,
        fs.ProficiencyLevel
    FROM Freelancers f
    INNER JOIN Users u              ON f.UserID = u.UserID
    INNER JOIN Freelancer_Skills fs ON f.FreelancerID = fs.FreelancerID
    INNER JOIN AI_Skills s          ON fs.SkillID = s.SkillID
    WHERE u.AccountStatus = 'Active'
      AND (
          s.SkillName LIKE '%' + @SkillKeyword + '%'
          OR s.Category LIKE '%' + @SkillKeyword + '%'
      )
    ORDER BY
        CASE fs.ProficiencyLevel
            WHEN 'Expert' THEN 1
            WHEN 'Intermediate' THEN 2
            WHEN 'Beginner' THEN 3
            ELSE 4
        END,
        f.AverageRating DESC,
        f.ExperienceYears DESC;
END;
GO