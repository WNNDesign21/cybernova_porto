let signer;
let contract;

async function connectWallet() {
  const provider = new ethers.providers.Web3Provider(window.ethereum);
  await provider.send("eth_requestAccounts", []);
  signer = provider.getSigner();
  const contractAddress = "YOUR_DEPLOYED_CONTRACT_ADDRESS"; // ganti nanti setelah deploy
  const abi = [ 
    "function mintTicket(address recipient, string memory tokenURI) public"
  ];
  contract = new ethers.Contract(contractAddress, abi, signer);
  alert("Wallet connected!");
}

async function mintNFT() {
  const address = await signer.getAddress();
  const uri = "https://YOUR-METADATA-LINK/metadata.json"; // ganti nanti ke metadata IPFS
  const tx = await contract.mintTicket(address, uri);
  await tx.wait();
  alert("Ticket NFT minted successfully!");
}
