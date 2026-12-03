USE AI_Freelance_DB;
GO


DECLARE @UserClient1 INT, @UserClient2 INT, @UserFree1 INT, @UserFree2 INT;

SELECT TOP 1 @UserClient1 = UserID FROM dbo.Users WHERE UserRole = 'Client' ORDER BY UserID;
SELECT TOP 1 @UserClient2 = UserID FROM dbo.Users WHERE UserRole = 'Client' AND UserID <> ISNULL(@UserClient1, -1) ORDER BY UserID;
SELECT TOP 1 @UserFree1   = UserID FROM dbo.Users WHERE UserRole = 'Freelancer' ORDER BY UserID;
SELECT TOP 1 @UserFree2   = UserID FROM dbo.Users WHERE UserRole = 'Freelancer' AND UserID <> ISNULL(@UserFree1, -1) ORDER BY UserID;

IF @UserClient1 IS NULL
BEGIN
    INSERT INTO dbo.Users (FullName, Email, PasswordHash, UserRole, AccountStatus)
    VALUES ('Kasun Perera', 'kasun.client@example.com', 'hash_demo_1', 'Client', 'Active');
    SET @UserClient1 = SCOPE_IDENTITY();
END;

IF @UserClient2 IS NULL
BEGIN
    INSERT INTO dbo.Users (FullName, Email, PasswordHash, UserRole, AccountStatus)
    VALUES ('Nimali Fernando', 'nimali.client@example.com', 'hash_demo_2', 'Client', 'Active');
    SET @UserClient2 = SCOPE_IDENTITY();
END;

IF @UserFree1 IS NULL
BEGIN
    INSERT INTO dbo.Users (FullName, Email, PasswordHash, UserRole, AccountStatus)
    VALUES ('Dinuka Silva', 'dinuka.ai@example.com', 'hash_demo_3', 'Freelancer', 'Active');
    SET @UserFree1 = SCOPE_IDENTITY();
END;

IF @UserFree2 IS NULL
BEGIN
    INSERT INTO dbo.Users (FullName, Email, PasswordHash, UserRole, AccountStatus)
    VALUES ('Tharindu Jayasinghe', 'tharindu.ml@example.com', 'hash_demo_4', 'Freelancer', 'Active');
    SET @UserFree2 = SCOPE_IDENTITY();
END;


DECLARE @Client1Id INT, @Client2Id INT;
SELECT TOP 1 @Client1Id = ClientID FROM dbo.Clients ORDER BY ClientID;
SELECT TOP 1 @Client2Id = ClientID FROM dbo.Clients WHERE ClientID <> ISNULL(@Client1Id, -1) ORDER BY ClientID;

IF @Client1Id IS NULL
BEGIN
    INSERT INTO dbo.Clients (UserID, CompanyName, Industry, Country)
    VALUES (@UserClient1, 'Lanka Smart Tech', 'AI & SaaS', 'Sri Lanka');
    SET @Client1Id = SCOPE_IDENTITY();
END;

IF @Client2Id IS NULL
BEGIN
    INSERT INTO dbo.Clients (UserID, CompanyName, Industry, Country)
    VALUES (@UserClient2, 'Ceylon Retail Analytics', 'Retail & E-Commerce', 'Sri Lanka');
    SET @Client2Id = SCOPE_IDENTITY();
END;


DECLARE @Free1Id INT, @Free2Id INT;
SELECT TOP 1 @Free1Id = FreelancerID FROM dbo.Freelancers ORDER BY FreelancerID;
SELECT TOP 1 @Free2Id = FreelancerID FROM dbo.Freelancers WHERE FreelancerID <> ISNULL(@Free1Id, -1) ORDER BY FreelancerID;

IF @Free1Id IS NULL
BEGIN
    INSERT INTO dbo.Freelancers (UserID, Headline, Bio, HourlyRate, ExperienceYears, AverageRating)
    VALUES (@UserFree1, 'AI & NLP Engineer', 'Building chatbots and ML pipelines.', 45.00, 4, 4.80);
    SET @Free1Id = SCOPE_IDENTITY();
END;

IF @Free2Id IS NULL
BEGIN
    INSERT INTO dbo.Freelancers (UserID, Headline, Bio, HourlyRate, ExperienceYears, AverageRating)
    VALUES (@UserFree2, 'Data Scientist & ML Specialist', 'Predictive analytics and computer vision.', 50.00, 5, 4.90);
    SET @Free2Id = SCOPE_IDENTITY();
END;


IF NOT EXISTS (SELECT 1 FROM dbo.Projects WHERE ProjectStatus = 'Completed')
BEGIN
    INSERT INTO dbo.Projects (ClientID, ProjectTitle, Description, Budget, Deadline, ProjectStatus, PostedDate)
    VALUES
        (@Client1Id, 'AI Customer Support Chatbot', 'NLP chatbot integrated with knowledge base.', 1200.00, DATEADD(day, -25, GETDATE()), 'Completed', DATEADD(day, -45, GETDATE())),
        (@Client1Id, 'Invoice OCR Data Extractor', 'Document parsing pipeline for scanned invoices.', 950.00, DATEADD(day, -20, GETDATE()), 'Completed', DATEADD(day, -40, GETDATE())),
        (@Client2Id, 'Demand Forecasting Model', 'Time-series sales forecasting model.', 1500.00, DATEADD(day, -16, GETDATE()), 'Completed', DATEADD(day, -35, GETDATE())),
        (@Client2Id, 'Product Recommendation Engine', 'Collaborative filtering recommendation API.', 1800.00, DATEADD(day, -12, GETDATE()), 'Completed', DATEADD(day, -30, GETDATE())),
        (@Client1Id, 'Sentiment Analysis Dashboard', 'Social media sentiment monitoring dashboard.', 850.00, DATEADD(day, -8, GETDATE()), 'Completed', DATEADD(day, -24, GETDATE())),
        (@Client2Id, 'Fraud Detection Classifier', 'Anomaly detection model for transactions.', 2000.00, DATEADD(day, -4, GETDATE()), 'Completed', DATEADD(day, -20, GETDATE()));
END;


DECLARE @ProjID INT, @Budget DECIMAL(18, 2), @AssignedFreeId INT, @ProposalID INT, @AssignID INT, @idx INT = 0;

DECLARE proj_cursor CURSOR LOCAL FAST_FORWARD FOR
    SELECT p.ProjectID, ISNULL(p.Budget, 0.00)
    FROM dbo.Projects p
    WHERE p.ProjectStatus = 'Completed'
    ORDER BY p.ProjectID;

OPEN proj_cursor;
FETCH NEXT FROM proj_cursor INTO @ProjID, @Budget;

WHILE @@FETCH_STATUS = 0
BEGIN
    SET @idx = @idx + 1;
    SET @AssignedFreeId = CASE WHEN @idx % 2 = 1 THEN @Free1Id ELSE @Free2Id END;

    SELECT @ProposalID = ProposalID
    FROM dbo.Proposals
    WHERE ProjectID = @ProjID AND FreelancerID = @AssignedFreeId;

    IF @ProposalID IS NULL
    BEGIN
        INSERT INTO dbo.Proposals (ProjectID, FreelancerID, BidAmount, EstimatedDays, CoverLetter, ProposalStatus, SubmittedDate)
        VALUES (
            @ProjID,
            @AssignedFreeId,
            @Budget,
            14,
            'Proposal submitted for completed project.',
            'Accepted',
            DATEADD(day, -22, GETDATE())
        );
        SET @ProposalID = SCOPE_IDENTITY();
    END;

    SELECT @AssignID = AssignmentID
    FROM dbo.Project_Assignments
    WHERE ProjectID = @ProjID AND FreelancerID = @AssignedFreeId;

    IF @AssignID IS NULL
    BEGIN
        INSERT INTO dbo.Project_Assignments (ProjectID, FreelancerID, ProposalID, AssignedDate, CompletionDate)
        VALUES (@ProjID, @AssignedFreeId, @ProposalID, DATEADD(day, -20, GETDATE()), DATEADD(day, -3, GETDATE()));
        SET @AssignID = SCOPE_IDENTITY();
    END;

    IF NOT EXISTS (SELECT 1 FROM dbo.Payments WHERE AssignmentID = @AssignID)
    BEGIN
        INSERT INTO dbo.Payments (AssignmentID, AmountPaid, PlatformFee, PaymentMethod, PaymentStatus, PaymentDate)
        VALUES (
            @AssignID,
            @Budget,
            ROUND(@Budget * 0.10, 2),
            CASE WHEN @idx % 2 = 1 THEN 'Bank Transfer' ELSE 'Card' END,
            'Completed',
            DATEADD(day, -2, GETDATE())
        );
    END;

    SET @ProposalID = NULL;
    SET @AssignID = NULL;
    FETCH NEXT FROM proj_cursor INTO @ProjID, @Budget;
END;

CLOSE proj_cursor;
DEALLOCATE proj_cursor;
GO


DECLARE @RevClient1 INT, @RevClient2 INT, @RevFree1 INT, @RevFree2 INT;
DECLARE @P1 INT, @P2 INT, @P3 INT, @P4 INT, @P5 INT, @P6 INT;

SELECT TOP 1 @RevClient1 = UserID FROM dbo.Users WHERE UserRole = 'Client' ORDER BY UserID;
SELECT TOP 1 @RevClient2 = UserID FROM dbo.Users WHERE UserRole = 'Client' AND UserID <> ISNULL(@RevClient1, -1) ORDER BY UserID;
SET @RevClient2 = ISNULL(@RevClient2, @RevClient1);

SELECT TOP 1 @RevFree1 = UserID FROM dbo.Users WHERE UserRole = 'Freelancer' ORDER BY UserID;
SELECT TOP 1 @RevFree2 = UserID FROM dbo.Users WHERE UserRole = 'Freelancer' AND UserID <> ISNULL(@RevFree1, -1) ORDER BY UserID;
SET @RevFree2 = ISNULL(@RevFree2, @RevFree1);

;WITH CompletedProj AS (
    SELECT ProjectID, ROW_NUMBER() OVER (ORDER BY ProjectID) AS rn
    FROM dbo.Projects
    WHERE ProjectStatus = 'Completed'
)
SELECT
    @P1 = MAX(CASE WHEN rn = 1 THEN ProjectID END),
    @P2 = MAX(CASE WHEN rn = 2 THEN ProjectID END),
    @P3 = MAX(CASE WHEN rn = 3 THEN ProjectID END),
    @P4 = MAX(CASE WHEN rn = 4 THEN ProjectID END),
    @P5 = MAX(CASE WHEN rn = 5 THEN ProjectID END),
    @P6 = MAX(CASE WHEN rn = 6 THEN ProjectID END)
FROM CompletedProj;

SET @P2 = ISNULL(@P2, @P1);
SET @P3 = ISNULL(@P3, @P1);
SET @P4 = ISNULL(@P4, @P1);
SET @P5 = ISNULL(@P5, @P1);
SET @P6 = ISNULL(@P6, @P1);

INSERT INTO dbo.Reviews (ProjectID, ReviewerUserID, RevieweeUserID, Rating, Comment, ReviewDate)
SELECT v.ProjectID, v.ReviewerUserID, v.RevieweeUserID, v.Rating, v.Comment, v.ReviewDate
FROM (VALUES
    (@P1, @RevClient1, @RevFree1, 5, 'Delivered a clean AI chatbot ahead of schedule with great accuracy.', DATEADD(day, -24, GETDATE())),
    (@P1, @RevFree1, @RevClient1, 5, 'Clear project scope, quick responses, and smooth milestone sign-off.', DATEADD(day, -23, GETDATE())),
    (@P2, @RevClient1, @RevFree2, 4, 'Strong OCR extraction quality with minor edge-case tuning needed.', DATEADD(day, -19, GETDATE())),
    (@P2, @RevFree2, @RevClient1, 5, 'Well-organized sample invoices and helpful technical feedback.', DATEADD(day, -18, GETDATE())),
    (@P3, @RevClient2, @RevFree1, 5, 'Forecasting model improved inventory planning noticeably.', DATEADD(day, -15, GETDATE())),
    (@P3, @RevFree1, @RevClient2, 4, 'Collaborative client with realistic deadlines and clear goals.', DATEADD(day, -14, GETDATE())),
    (@P4, @RevClient2, @RevFree2, 5, 'Fast recommendation API with clean documentation and tests.', DATEADD(day, -11, GETDATE())),
    (@P4, @RevFree2, @RevClient2, 5, 'Great communication throughout model training and deployment.', DATEADD(day, -10, GETDATE())),
    (@P5, @RevClient1, @RevFree1, 4, 'Clear sentiment dashboard with helpful visual summaries.', DATEADD(day, -7, GETDATE())),
    (@P5, @RevFree1, @RevClient1, 4, 'Smooth feedback loop and timely project completion.', DATEADD(day, -6, GETDATE())),
    (@P6, @RevClient2, @RevFree2, 5, 'Thorough model evaluation and reliable fraud detection pipeline.', DATEADD(day, -3, GETDATE())),
    (@P6, @RevFree2, @RevClient2, 5, 'Seamless final handoff and prompt payment completion.', DATEADD(day, -2, GETDATE()))
) AS v(ProjectID, ReviewerUserID, RevieweeUserID, Rating, Comment, ReviewDate)
WHERE v.ProjectID IS NOT NULL
  AND v.ReviewerUserID IS NOT NULL
  AND v.RevieweeUserID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1
      FROM dbo.Reviews r
      WHERE r.ProjectID = v.ProjectID
        AND r.ReviewerUserID = v.ReviewerUserID
        AND r.RevieweeUserID = v.RevieweeUserID
  );
GO


IF OBJECT_ID('dbo.vw_ProjectPaymentSummary', 'V') IS NOT NULL
    DROP VIEW dbo.vw_ProjectPaymentSummary;
GO

CREATE VIEW dbo.vw_ProjectPaymentSummary
AS
SELECT
    p.ProjectID,
    p.ProjectTitle,
    p.ProjectStatus,
    cl.ClientID,
    c.UserID AS ClientUserID,
    c.FullName AS ClientName,
    cl.CompanyName AS ClientCompany,
    pa.FreelancerID,
    f.UserID AS FreelancerUserID,
    f.FullName AS FreelancerName,
    ISNULL(pay.AmountPaid, ISNULL(p.Budget, 0.00)) AS AgreedPrice,
    ISNULL(pay.PlatformFee, ROUND(ISNULL(p.Budget, 0.00) * 0.10, 2)) AS PlatformFee,
    ISNULL(pay.AmountPaid, ISNULL(p.Budget, 0.00)) - ISNULL(pay.PlatformFee, ROUND(ISNULL(p.Budget, 0.00) * 0.10, 2)) AS FreelancerPayout,
    ISNULL(pay.PaymentStatus, CASE WHEN p.ProjectStatus = 'Completed' THEN 'Completed' ELSE 'Pending' END) AS PaymentStatus,
    pay.PaymentMethod,
    pay.PaymentDate
FROM dbo.Projects AS p
LEFT JOIN dbo.Clients AS cl
    ON p.ClientID = cl.ClientID
LEFT JOIN dbo.Users AS c
    ON cl.UserID = c.UserID
LEFT JOIN dbo.Project_Assignments AS pa
    ON p.ProjectID = pa.ProjectID
LEFT JOIN dbo.Freelancers AS fr
    ON pa.FreelancerID = fr.FreelancerID
LEFT JOIN dbo.Users AS f
    ON fr.UserID = f.UserID
LEFT JOIN dbo.Payments AS pay
    ON pa.AssignmentID = pay.AssignmentID;
GO


IF OBJECT_ID('dbo.vw_FreelancerPerformance', 'V') IS NOT NULL
    DROP VIEW dbo.vw_FreelancerPerformance;
GO

CREATE VIEW dbo.vw_FreelancerPerformance
AS
WITH CompletedStats AS (
    SELECT
        fr.UserID AS FreelancerUserID,
        COUNT(DISTINCT p.ProjectID) AS CompletedProjectsCount,
        SUM(
            ISNULL(pay.AmountPaid, ISNULL(p.Budget, 0.00))
            - ISNULL(pay.PlatformFee, ROUND(ISNULL(p.Budget, 0.00) * 0.10, 2))
        ) AS TotalEarnings
    FROM dbo.Project_Assignments AS pa
    INNER JOIN dbo.Projects AS p
        ON pa.ProjectID = p.ProjectID
    INNER JOIN dbo.Freelancers AS fr
        ON pa.FreelancerID = fr.FreelancerID
    LEFT JOIN dbo.Payments AS pay
        ON pa.AssignmentID = pay.AssignmentID
    WHERE p.ProjectStatus = 'Completed'
    GROUP BY fr.UserID
),
RatingStats AS (
    SELECT
        r.RevieweeUserID AS FreelancerUserID,
        CAST(AVG(CAST(r.Rating AS DECIMAL(4, 2))) AS DECIMAL(3, 2)) AS AverageRating,
        COUNT(*) AS TotalReviewsCount
    FROM dbo.Reviews AS r
    GROUP BY r.RevieweeUserID
)
SELECT
    u.UserID AS FreelancerID,
    u.FullName AS FreelancerName,
    u.Email,
    ISNULL(cs.CompletedProjectsCount, 0) AS CompletedProjectsCount,
    ISNULL(cs.TotalEarnings, 0.00) AS TotalEarnings,
    ISNULL(rs.AverageRating, 0.00) AS AverageRating,
    ISNULL(rs.TotalReviewsCount, 0) AS TotalReviewsCount
FROM dbo.Users AS u
LEFT JOIN CompletedStats AS cs
    ON u.UserID = cs.FreelancerUserID
LEFT JOIN RatingStats AS rs
    ON u.UserID = rs.FreelancerUserID
WHERE u.UserRole = 'Freelancer'
   OR cs.FreelancerUserID IS NOT NULL
   OR rs.FreelancerUserID IS NOT NULL;
GO