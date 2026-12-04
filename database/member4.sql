
USE AI_Freelance_DB;
GO

SET IDENTITY_INSERT dbo.Projects ON;

INSERT INTO dbo.Projects (ProjectID, ClientID, ProjectTitle, Description, Budget, Deadline, ProjectStatus, PostedDate) VALUES
(101, 1, 'Customer Support Chatbot', 'Build a chatbot to answer common customer questions.', 4500.00, '20270215', 'Open', '20261101 09:00:00'),
(102, 2, 'Product Image Classifier', 'Develop an image classification system to classify product photos into 20 categories.', 3200.00, '20270130', 'Open', '20261103 10:30:00'),
(103, 3, 'Sentiment Analysis Dashboard', 'Develop a text analysis system and dashboard that scores customer review sentiment.', 2800.00, '20261220', 'In Progress', '20261012 14:00:00'),
(104, 4, 'Invoice OCR Extraction', 'Extract vendor, date and totals from scanned invoices automatically.', 3800.00, '20261228', 'In Progress', '20261015 11:15:00'),
(105, 5, 'E-commerce Recommendation Engine', 'Develop a recommendation system for an online fashion store.', 6000.00, '20270310', 'Open', '20261105 08:45:00'),
(106, 1, 'Voice Assistant for Clinic', 'Develop a speech-to-text assistant for booking clinic appointments.', 5200.00, '20261120', 'Completed', '20260901 13:20:00'),
(107, 2, 'Demand Forecasting Model', 'Develop a time-series model predicting weekly demand for 300 products.', 4100.00, '20270201', 'Open', '20261108 16:00:00'),
(108, 3, 'Fraud Detection Prototype', 'Develop a prototype for detecting unusual credit card transactions.', 7000.00, '20270325', 'Open', '20261110 09:30:00'),
(109, 4, 'Document Summarizer', 'Summarise long legal documents into one-page briefs.', 2500.00, '20261115', 'Completed', '20260910 10:00:00'),
(110, 5, 'Face Mask Detection System', 'Develop a real-time image detection system for building entrances.', 3000.00, '20270118', 'Open', '20261112 12:10:00'),
(111, 1, 'Resume Screening Tool', 'Rank incoming resumes against a job description using text matching.', 3500.00, '20270220', 'Open', '20261118 15:40:00'),
(112, 2, 'Text-to-SQL Assistant', 'Allow non-technical staff to query the sales database in plain English.', 4800.00, '20270305', 'Open', '20261122 09:05:00');

SET IDENTITY_INSERT dbo.Projects OFF;
GO

INSERT INTO dbo.Project_Requirements (ProjectID, SkillID) VALUES
(101, 1), (101, 2),
(102, 3), (102, 4),
(103, 2), (103, 5),
(104, 3), (104, 6),
(105, 7), (105, 8),
(106, 9), (106, 1),
(107, 8), (107, 10),
(108, 7), (108, 10),
(109, 1), (109, 2),
(110, 3), (110, 4),
(111, 2), (111, 5),
(112, 1), (112, 6);
GO

SET IDENTITY_INSERT dbo.Proposals ON;

INSERT INTO dbo.Proposals (ProposalID, ProjectID, FreelancerID, BidAmount, EstimatedDays, CoverLetter, ProposalStatus, SubmittedDate) VALUES
(101, 101, 1, 4300.00, 30, 'I have developed three customer support chatbots and can deliver a tested version quickly.', 'Pending', '20261102 10:00:00'),
(102, 101, 2, 4500.00, 28, 'Experienced with chatbot development and conversation design for support teams.', 'Pending', '20261102 15:30:00'),
(103, 102, 3, 3000.00, 21, 'Image classification is my specialty; I will include a full evaluation report.', 'Pending', '20261104 09:20:00'),
(104, 103, 4, 2700.00, 25, 'I will build the sentiment analysis system and a clean dashboard with weekly reports.', 'Accepted', '20261013 11:00:00'),
(105, 103, 5, 2800.00, 30, 'Happy to deliver a text analysis solution with accurate sentiment scoring.', 'Rejected', '20261013 17:45:00'),
(106, 104, 2, 3700.00, 35, 'OCR plus layout analysis; accuracy above 95% on printed invoices is realistic.', 'Accepted', '20261016 08:50:00'),
(107, 105, 1, 5800.00, 45, 'I have built recommendation systems for two retail clients and will improve your catalogue.', 'Pending', '20261106 12:00:00'),
(108, 105, 3, 6000.00, 50, 'A combination of collaborative and content-based filtering with a testing plan.', 'Pending', '20261107 10:10:00'),
(109, 106, 5, 5100.00, 40, 'Speech processing system with appointment-booking functionality, deployed on your server.', 'Accepted', '20260902 09:00:00'),
(110, 107, 4, 4000.00, 30, 'Statistical forecasting and gradient-boosting methods for product-level forecasting.', 'Pending', '20261109 14:25:00'),
(111, 108, 2, 6800.00, 45, 'I can develop a prototype for detecting unusual transaction patterns.', 'Pending', '20261111 11:35:00'),
(112, 109, 1, 2400.00, 20, 'Long-document summarisation with document splitting and structured summaries.', 'Accepted', '20260911 13:00:00'),
(113, 110, 3, 2900.00, 28, 'Real-time face mask detection running on edge hardware.', 'Pending', '20261113 09:40:00'),
(114, 111, 5, 3400.00, 25, 'Text-based resume ranking with explainable scoring for recruiters.', 'Pending', '20261119 16:15:00');

SET IDENTITY_INSERT dbo.Proposals OFF;
GO

IF OBJECT_ID('dbo.trg_UpdateProjectStatusOnAssign', 'TR') IS NOT NULL
    DROP TRIGGER dbo.trg_UpdateProjectStatusOnAssign;
GO

CREATE TRIGGER dbo.trg_UpdateProjectStatusOnAssign
ON dbo.Project_Assignments
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE p
       SET p.ProjectStatus = 'In Progress'
      FROM dbo.Projects p
      INNER JOIN inserted i ON i.ProjectID = p.ProjectID;
END;
GO

IF OBJECT_ID('dbo.trg_UpdateProjectStatusOnPayment', 'TR') IS NOT NULL
    DROP TRIGGER dbo.trg_UpdateProjectStatusOnPayment;
GO

CREATE TRIGGER dbo.trg_UpdateProjectStatusOnPayment
ON dbo.Payments
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE p
       SET p.ProjectStatus = 'Completed'
      FROM dbo.Projects p
      INNER JOIN dbo.Project_Assignments a ON a.ProjectID = p.ProjectID
      INNER JOIN inserted i ON i.AssignmentID = a.AssignmentID;
END;
GO
