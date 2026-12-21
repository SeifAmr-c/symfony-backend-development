#[Route('/administration', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'dashboard', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->json(['message' => 'Welcome to the administration area.']);
    }
}
