USE AI_Freelance_DB;


INSERT INTO Users (FullName, Email, PasswordHash, UserRole, Phone) VALUES
('Nimal Perera',        'nimal.perera@example.com',   'sample_hash_01', 'Freelancer', '0771000001'),
('Ayesha Fernando',     'ayesha.fernando@example.com','sample_hash_02', 'Freelancer', '0771000002'),
('Kasun Silva',         'kasun.silva@example.com',    'sample_hash_03', 'Freelancer', '0771000003'),
('Sanduni Jayawardena', 'sanduni.j@example.com',      'sample_hash_04', 'Freelancer', '0771000004'),
('Ruwan Wickramasinghe','ruwan.w@example.com',        'sample_hash_05', 'Freelancer', '0771000005'),
('Dilini Gunasekara',   'dilini.g@example.com',       'sample_hash_06', 'Freelancer', '0771000006'),
('Tharindu Rajapaksha', 'tharindu.r@example.com',     'sample_hash_07', 'Freelancer', '0771000007'),
('Hansini Abeysekara',  'hansini.a@example.com',      'sample_hash_08', 'Freelancer', '0771000008'),
('Mohamed Rizwan',      'rizwan.m@example.com',       'sample_hash_09', 'Freelancer', '0771000009'),
('Chamara Dissanayake', 'chamara.d@example.com',      'sample_hash_10', 'Freelancer', '0771000010');


INSERT INTO Freelancers (UserID, Headline, Bio, HourlyRate, ExperienceYears) VALUES
((SELECT UserID FROM Users WHERE Email='nimal.perera@example.com'),   'Machine Learning Engineer', 'Builds predictive models for business data.', 35.00, 6),
((SELECT UserID FROM Users WHERE Email='ayesha.fernando@example.com'),'NLP Specialist', 'Chatbots, summarization and text analysis.', 40.00, 5),
((SELECT UserID FROM Users WHERE Email='kasun.silva@example.com'),    'Computer Vision Developer', 'Image classification and detection systems.', 38.00, 4),
((SELECT UserID FROM Users WHERE Email='sanduni.j@example.com'),      'Data Analyst', 'Dashboards and data visualization.', 25.00, 3),
((SELECT UserID FROM Users WHERE Email='ruwan.w@example.com'),        'Deep Learning Researcher', 'Neural network design and training.', 50.00, 8),
((SELECT UserID FROM Users WHERE Email='dilini.g@example.com'),       'Generative AI Consultant', 'LLM applications and fine-tuning.', 45.00, 4),
((SELECT UserID FROM Users WHERE Email='tharindu.r@example.com'),     'Applied ML Developer', 'Production machine learning pipelines.', 42.00, 5),
((SELECT UserID FROM Users WHERE Email='hansini.a@example.com'),      'Forecasting Specialist', 'Time-series and demand forecasting.', 30.00, 3),
((SELECT UserID FROM Users WHERE Email='rizwan.m@example.com'),       'Prompt Engineer', 'Prompt design for generative AI tools.', 28.00, 2),
((SELECT UserID FROM Users WHERE Email='chamara.d@example.com'),      'AI Solutions Architect', 'End-to-end AI system design.', 55.00, 9);


INSERT INTO AI_Skills (SkillName, Category) VALUES
('Python for Machine Learning', 'Machine Learning'),
('Supervised Learning Models',  'Machine Learning'),
('Neural Network Design',       'Deep Learning'),
('Model Training with PyTorch', 'Deep Learning'),
('Text Summarization',          'Natural Language Processing'),
('Sentiment Analysis',          'Natural Language Processing'),
('Image Classification',        'Computer Vision'),
('Object Detection',            'Computer Vision'),
('Prompt Engineering',          'Generative AI'),
('LLM Fine-Tuning',             'Generative AI'),
('Data Visualization',          'Data Analytics'),
('Time-Series Forecasting',     'Data Analytics');


INSERT INTO Freelancer_Skills (FreelancerID, SkillID, ProficiencyLevel)
SELECT f.FreelancerID, s.SkillID, v.Prof
FROM (VALUES
 ('nimal.perera@example.com',   'Python for Machine Learning', 'Expert'),
 ('nimal.perera@example.com',   'Supervised Learning Models',  'Expert'),
 ('ayesha.fernando@example.com','Text Summarization',          'Expert'),
 ('ayesha.fernando@example.com','Sentiment Analysis',          'Intermediate'),
 ('kasun.silva@example.com',    'Image Classification',        'Expert'),
 ('kasun.silva@example.com',    'Object Detection',            'Intermediate'),
 ('sanduni.j@example.com',      'Data Visualization',          'Expert'),
 ('sanduni.j@example.com',      'Time-Series Forecasting',     'Beginner'),
 ('ruwan.w@example.com',        'Neural Network Design',       'Expert'),
 ('ruwan.w@example.com',        'Model Training with PyTorch', 'Expert'),
 ('dilini.g@example.com',       'LLM Fine-Tuning',             'Expert'),
 ('dilini.g@example.com',       'Prompt Engineering',          'Intermediate'),
 ('tharindu.r@example.com',     'Python for Machine Learning', 'Intermediate'),
 ('tharindu.r@example.com',     'Model Training with PyTorch', 'Intermediate'),
 ('hansini.a@example.com',      'Time-Series Forecasting',     'Expert'),
 ('hansini.a@example.com',      'Data Visualization',          'Intermediate'),
 ('rizwan.m@example.com',       'Prompt Engineering',          'Expert'),
 ('rizwan.m@example.com',       'Sentiment Analysis',          'Beginner'),
 ('chamara.d@example.com',      'Neural Network Design',       'Intermediate'),
 ('chamara.d@example.com',      'LLM Fine-Tuning',             'Intermediate')
) AS v(Email, SkillName, Prof)
JOIN Users u         ON u.Email = v.Email
JOIN Freelancers f   ON f.UserID = u.UserID
JOIN AI_Skills s     ON s.SkillName = v.SkillName;


INSERT INTO AI_Services (FreelancerID, ServiceTitle, Description, BasePrice, DeliveryDays)
SELECT f.FreelancerID, v.Title, v.Descr, v.Price, v.Days
FROM (VALUES
 ('nimal.perera@example.com',   'Customer Churn Prediction Model', 'Train and deliver a churn model with a short report.', 450.00, 10),
 ('ayesha.fernando@example.com','Support Chatbot Development',     'Build a chatbot for common customer questions.',     600.00, 14),
 ('ayesha.fernando@example.com','Document Summarization Tool',     'Automatic summaries for long documents.',            350.00, 7),
 ('kasun.silva@example.com',    'Product Image Classifier',        'Classify product photos into categories.',           500.00, 12),
 ('sanduni.j@example.com',      'Business Analytics Dashboard',    'Interactive dashboard from your sales data.',        300.00, 7),
 ('ruwan.w@example.com',        'Custom Neural Network Design',    'Design and train a network for your dataset.',       900.00, 21),
 ('dilini.g@example.com',       'LLM Fine-Tuning Package',         'Fine-tune a language model on your documents.',      800.00, 15),
 ('tharindu.r@example.com',     'ML Model Deployment',             'Deploy a trained model as a web service.',           400.00, 8),
 ('hansini.a@example.com',      'Sales Forecasting Report',        'Monthly demand forecast with charts.',               320.00, 6),
 ('rizwan.m@example.com',       'Prompt Library for Your Team',    'A tested set of prompts for your workflows.',        150.00, 4),
 ('chamara.d@example.com',      'AI Solution Architecture Review', 'Review and plan your AI system design.',             700.00, 10),
 ('kasun.silva@example.com',    'Object Detection for Video',      'Detect objects in video footage.',                   650.00, 16)
) AS v(Email, Title, Descr, Price, Days)
JOIN Users u       ON u.Email = v.Email
JOIN Freelancers f ON f.UserID = u.UserID;

Go
 
CREATE PROCEDURE sp_GetSkillServiceReport
AS
BEGIN
    SELECT 
        s.Category,
        s.SkillName,
        COUNT(DISTINCT fs.FreelancerID) AS TotalFreelancers,
        COUNT(DISTINCT srv.ServiceID) AS TotalServices,
        ISNULL(AVG(srv.BasePrice), 0) AS AverageServicePrice
    FROM AI_Skills s
    LEFT JOIN Freelancer_Skills fs ON s.SkillID = fs.SkillID
    LEFT JOIN AI_Services srv ON fs.FreelancerID = srv.FreelancerID
    GROUP BY s.Category, s.SkillName
    ORDER BY TotalFreelancers DESC, AverageServicePrice DESC;
END;
