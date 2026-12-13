<?php

namespace Wexample\SymfonyMailClientDs\Controller\Pages;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Wexample\SymfonyHelpers\Attribute\RouteDescription;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;
use Wexample\SymfonyHelpers\Helper\RoleHelper;
use Wexample\SymfonyLoader\Controller\AbstractPagesController;
use Wexample\SymfonyMailClient\Class\MailMessageQuery;
use Wexample\SymfonyMailClient\Entity\MailLabel;
use Wexample\SymfonyMailClient\Entity\MailMessage;
use Wexample\SymfonyMailClient\Entity\MailMessageSource;
use Wexample\SymfonyMailClient\Repository\MailLabelRepository;
use Wexample\SymfonyMailClient\Repository\MailMessageRepository;
use Wexample\SymfonyMailClient\Repository\MailMessageSourceRepository;
use Wexample\SymfonyMailClientDs\Traits\SymfonyMailClientDsBundleClassTrait;

/**
 * The signed-in account's mails, every account mixed, the newest first: its
 * views and labels on one side, with their counts, the list next, the mail
 * read beside it — its HTML served apart and sandboxed, its source to
 * download. Another account's mail is not found.
 */
#[Route(path: '/mail/', name: 'mail_client_')]
#[IsGranted(RoleHelper::ROLE_USER)]
final class MailController extends AbstractPagesController
{
    use SymfonyMailClientDsBundleClassTrait;

    final public const string ROUTE_INDEX = 'mail_client_index';
    final public const string ROUTE_HTML = 'mail_client_html';
    final public const string ROUTE_SOURCE = 'mail_client_source';

    /** Mails listed at once; the older ones on the next pages. */
    final public const int PAGE_SIZE = 50;

    /**
     * A mail's HTML stays its own: an origin of its own, no script, no form,
     * nothing fetched from outside — a remote image, its sender's tracker,
     * stays unloaded — but what the mail carries itself.
     */
    private const string HTML_POLICY = "sandbox allow-popups allow-popups-to-escape-sandbox; default-src 'none'; style-src 'unsafe-inline' data:; img-src data: cid:; font-src data:";

    #[RouteDescription('The signed-in account\'s mails, every account mixed, the newest first: a view — all, unread, left to sort, the trash — or a label, one of them read.')]
    #[Route(path: '', name: 'index')]
    public function index(Request $request, MailMessageRepository $messageRepository, MailLabelRepository $labelRepository): Response
    {
        $owner = $this->getOwner();
        $query = MailMessageQuery::from($request->query->getString('view'), $request->query->getString('label'));
        $count = $messageRepository->countOfOwner($owner, $query);
        $pages = max(1, (int) ceil($count / self::PAGE_SIZE));
        $page = min($pages, max(1, $request->query->getInt('page', 1)));
        $messages = $messageRepository->findOfOwner($owner, $query, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE);
        $id = $request->query->getString('id');
        $selected = '' !== $id && Uuid::isValid($id)
            ? $messageRepository->findOneOfOwner($id, $owner)
            : ($messages[0] ?? null);
        $labelCounts = $messageRepository->countByLabel($owner);

        return $this->renderPage('index', [
            'messages' => $messages,
            'selected' => $selected,
            'selected_labels' => $selected ? $messageRepository->findLabelPaths($selected) : [],
            'received_at' => $selected ? $messageRepository->findAccountAddresses($selected) : [],
            'count' => $count,
            'page' => $page,
            'pages' => $pages,
            'view' => $query->view,
            'label_id' => $query->labelId,
            'views' => $messageRepository->countViews($owner),
            // The owner's labels by path, a parent before its children, with their counts.
            'labels' => array_map(static fn (MailLabel $label): array => [
                'id' => (string) $label->getId(),
                'path' => $label->getPath(),
                'name' => $label->getName(),
                'depth' => substr_count($label->getPath(), MailLabel::SEPARATOR),
                'total' => $labelCounts[(string) $label->getId()]['total'] ?? 0,
                'unread' => $labelCounts[(string) $label->getId()]['unread'] ?? 0,
            ], $labelRepository->findOfOwner($owner)),
        ]);
    }

    /** Its HTML alone, for the page's iframe. */
    #[Route(path: '{id}/html', name: 'html', requirements: ['id' => Requirement::UUID], format: 'mail')]
    public function html(string $id, MailMessageRepository $messageRepository): Response
    {
        return new Response((string) $this->findMessage($id, $messageRepository)->getHtml(), Response::HTTP_OK, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => self::HTML_POLICY,
        ]);
    }

    /** The mail as it arrived, to open elsewhere. */
    #[Route(path: '{id}/source', name: 'source', requirements: ['id' => Requirement::UUID])]
    public function source(string $id, MailMessageRepository $messageRepository, MailMessageSourceRepository $sourceRepository): Response
    {
        /** @var MailMessageSource|null $source */
        $source = $sourceRepository->findOneBy(['message' => $this->findMessage($id, $messageRepository)]);

        return new Response($source?->getRaw() ?? throw $this->createNotFoundException(), Response::HTTP_OK, [
            'Content-Type' => 'message/rfc822',
            'Content-Disposition' => 'attachment; filename="'.$id.'.eml"',
        ]);
    }

    private function findMessage(string $id, MailMessageRepository $messageRepository): MailMessage
    {
        return $messageRepository->findOneOfOwner($id, $this->getOwner()) ?? throw $this->createNotFoundException();
    }

    private function getOwner(): UserEntityInterface
    {
        $user = $this->getUser();

        return $user instanceof UserEntityInterface ? $user : throw $this->createAccessDeniedException();
    }
}
