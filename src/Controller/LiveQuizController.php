<?php

namespace App\Controller;

use App\Application\Request\LiveQuizCreateQuestionRequest;
use App\Application\Request\LiveQuizCreateSessionRequest;
use App\Application\Request\LiveQuizJoinSessionRequest;
use App\Application\Request\LiveQuizRespondRequest;
use App\Application\Service\LiveQuizApplicationService;
use App\Application\View\LiveQuizParticipantView;
use App\Application\View\LiveQuizQuestionView;
use App\Application\View\LiveQuizResultView;
use App\Application\View\LiveQuizSessionView;
use App\Domain\Entity\Attendee;
use App\Domain\Entity\LiveQuizQuestion;
use App\Domain\Entity\LiveQuizSession;
use App\Security\Voter\LiveQuizVoter;
use App\Util\Exceptions\Response\PublicExceptionResponse;
use App\Util\SymfonyUtils\Mapper;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class LiveQuizController extends AbstractController
{
    public function __construct(
        private readonly LiveQuizApplicationService $liveQuizApplicationService,
    ) {
    }

    #[OA\Get(summary: 'List active sessions')]
    #[OA\Response(
        response: 200,
        description: 'Active live quiz sessions',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: LiveQuizSessionView::class)))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::LIST_SESSIONS)]
    public function listSessions(): Response
    {
        return $this->json(
            $this->liveQuizApplicationService->getActiveSessions()
        );
    }

    #[OA\Post(summary: 'Create a live quiz session')]
    #[OA\RequestBody(
        description: 'Live quiz session request',
        required: true,
        content: new OA\JsonContent(ref: new Model(type: LiveQuizCreateSessionRequest::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Session created',
        content: new OA\JsonContent(ref: new Model(type: LiveQuizSessionView::class))
    )]
    #[OA\Response(
        response: 400,
        description: 'Invalid input',
        content: new OA\JsonContent(ref: new Model(type: PublicExceptionResponse::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::CREATE_SESSION)]
    public function createSession(
        #[MapRequestPayload] LiveQuizCreateSessionRequest $req,
    ): Response {
        /** @var Attendee $attendee */
        $attendee = $this->getUser();

        return $this->json(
            $this->liveQuizApplicationService->createSession($req, $attendee),
            Response::HTTP_CREATED
        );
    }

    #[OA\Post(summary: 'Join a live quiz session with its password')]
    #[OA\RequestBody(
        description: 'Join session request',
        required: true,
        content: new OA\JsonContent(ref: new Model(type: LiveQuizJoinSessionRequest::class))
    )]
    #[OA\Response(
        response: 200,
        description: 'Joined session',
        content: new OA\JsonContent(ref: new Model(type: LiveQuizParticipantView::class))
    )]
    #[OA\Response(
        response: 400,
        description: 'Invalid input',
        content: new OA\JsonContent(ref: new Model(type: PublicExceptionResponse::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::JOIN_SESSION)]
    public function joinSession(
        #[MapRequestPayload] LiveQuizJoinSessionRequest $req,
    ): Response {
        /** @var Attendee $attendee */
        $attendee = $this->getUser();

        return $this->json(
            $this->liveQuizApplicationService->joinSession($req, $attendee)
        );
    }

    #[OA\Get(summary: 'Get the session the current attendee has joined')]
    #[OA\Response(
        response: 200,
        description: 'Joined session, or null when not joined',
        content: new OA\JsonContent(ref: new Model(type: LiveQuizParticipantView::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::JOIN_SESSION)]
    public function getJoinedSession(): Response
    {
        /** @var Attendee $attendee */
        $attendee = $this->getUser();

        return $this->json($this->liveQuizApplicationService->getJoinedSession($attendee));
    }

    #[OA\Post(summary: 'Add a question to a session')]
    #[OA\Parameter(name: 'session', description: 'ID of the live quiz session', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\RequestBody(
        description: 'Live quiz question request',
        required: true,
        content: new OA\JsonContent(ref: new Model(type: LiveQuizCreateQuestionRequest::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Question created',
        content: new OA\JsonContent(ref: new Model(type: LiveQuizQuestionView::class))
    )]
    #[OA\Response(
        response: 400,
        description: 'Invalid input',
        content: new OA\JsonContent(ref: new Model(type: PublicExceptionResponse::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::MANAGE_QUESTION)]
    public function createQuestion(
        #[MapEntity(id: 'session')] LiveQuizSession $session,
        #[MapRequestPayload] LiveQuizCreateQuestionRequest $req,
    ): Response {
        return $this->json(
            $this->liveQuizApplicationService->createQuestion($session, $req),
            Response::HTTP_CREATED
        );
    }

    #[OA\Post(summary: 'Push a question to the participants of a session')]
    #[OA\Parameter(name: 'session', description: 'ID of the live quiz session', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter(name: 'question', description: 'ID of the live quiz question', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Question pushed',
        content: new OA\JsonContent(ref: new Model(type: LiveQuizQuestionView::class))
    )]
    #[OA\Response(
        response: 400,
        description: 'Question does not belong to the session, or session is inactive',
        content: new OA\JsonContent(ref: new Model(type: PublicExceptionResponse::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::MANAGE_QUESTION)]
    public function pushQuestion(
        #[MapEntity(id: 'session')] LiveQuizSession $session,
        #[MapEntity(id: 'question')] LiveQuizQuestion $question,
    ): Response {
        return $this->json(
            $this->liveQuizApplicationService->pushQuestion($session, $question)
        );
    }

    #[OA\Get(summary: 'Get the question currently pushed in a session')]
    #[OA\Parameter(name: 'session', description: 'ID of the live quiz session', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Current question, or null when none is active',
        content: new OA\JsonContent(ref: new Model(type: LiveQuizQuestionView::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::VIEW_CURRENT)]
    public function getCurrentQuestion(
        #[MapEntity(id: 'session')] LiveQuizSession $session,
    ): Response {
        $question = $this->liveQuizApplicationService->getCurrentQuestion($session);

        if ($question === null) {
            return $this->json(null);
        }

        return $this->json(Mapper::mapOne($question, LiveQuizQuestionView::class));
    }

    #[OA\Post(summary: 'Submit an answer to a question')]
    #[OA\Parameter(name: 'session', description: 'ID of the live quiz session', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter(name: 'question', description: 'ID of the live quiz question', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\RequestBody(
        description: 'Selected option',
        required: true,
        content: new OA\JsonContent(ref: new Model(type: LiveQuizRespondRequest::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Response submitted',
        content: new OA\JsonContent(properties: [new OA\Property(property: 'submitted', type: 'boolean', example: true)], type: 'object')
    )]
    #[OA\Response(
        response: 400,
        description: 'Invalid input or already answered',
        content: new OA\JsonContent(ref: new Model(type: PublicExceptionResponse::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::SUBMIT_RESPONSE)]
    public function submitResponse(
        #[MapEntity(id: 'session')] LiveQuizSession $session,
        #[MapEntity(id: 'question')] LiveQuizQuestion $question,
        #[MapRequestPayload] LiveQuizRespondRequest $req,
    ): Response {
        /** @var Attendee $attendee */
        $attendee = $this->getUser();

        $this->liveQuizApplicationService->submitResponse($session, $question, $req, $attendee);

        return $this->json(['submitted' => true], Response::HTTP_CREATED);
    }

    #[OA\Get(summary: 'Get the aggregated results of a question')]
    #[OA\Parameter(name: 'session', description: 'ID of the live quiz session', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter(name: 'question', description: 'ID of the live quiz question', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Question results',
        content: new OA\JsonContent(ref: new Model(type: LiveQuizResultView::class))
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::VIEW_RESULTS)]
    public function getResults(
        #[MapEntity(id: 'session')] LiveQuizSession $session,
        #[MapEntity(id: 'question')] LiveQuizQuestion $question,
    ): Response {
        return $this->json(
            $this->liveQuizApplicationService->getResults($session, $question)
        );
    }

    #[OA\Post(summary: 'Deactivate a session')]
    #[OA\Parameter(name: 'session', description: 'ID of the live quiz session', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 204,
        description: 'Session deactivated'
    )]
    #[OA\Tag(name: 'Live Quiz')]
    #[IsGranted(LiveQuizVoter::DEACTIVATE_SESSION)]
    public function deactivateSession(
        #[MapEntity(id: 'session')] LiveQuizSession $session,
    ): Response {
        $this->liveQuizApplicationService->deactivateSession($session);

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
